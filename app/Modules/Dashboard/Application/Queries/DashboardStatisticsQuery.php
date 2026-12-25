<?php

namespace App\Modules\Dashboard\Application\Queries;

use App\Models\User;
use App\Modules\Approval\Domain\Enums\ApprovalAction;
use App\Modules\Approval\Domain\Models\TicketStatusHistory;
use App\Modules\ExternalService\Domain\Enums\ExternalDeliveryStatus;
use App\Modules\ExternalService\Domain\Models\ExternalDelivery;
use App\Modules\Ticket\Domain\Enums\TicketStatus;
use App\Modules\Ticket\Domain\Models\Ticket;
use App\Modules\User\Domain\Enums\UserRole;
use Illuminate\Support\Facades\DB;

class DashboardStatisticsQuery
{
    /**
     * @return array<string, mixed>
     */
    public function for(User $user): array
    {
        return match ($user->role) {
            UserRole::User => $this->forUser($user),
            UserRole::AdminLevel1 => $this->forAdminLevel1($user),
            UserRole::AdminLevel2 => $this->forAdminLevel2(),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function forUser(User $user): array
    {
        $counts = Ticket::query()
            ->whereBelongsTo($user)
            ->select('status', DB::raw('count(*) as aggregate'))
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $pending = (int) ($counts[TicketStatus::PendingLevel1->value] ?? 0)
            + (int) ($counts[TicketStatus::PendingLevel2->value] ?? 0)
            + (int) ($counts[TicketStatus::PendingWebService->value] ?? 0)
            + (int) ($counts[TicketStatus::WebServiceFailed->value] ?? 0);

        return [
            'role' => $user->role->value,
            'total_tickets' => (int) $counts->sum(),
            'pending_tickets' => $pending,
            'approved_tickets' => (int) ($counts[TicketStatus::PendingLevel2->value] ?? 0)
                + (int) ($counts[TicketStatus::PendingWebService->value] ?? 0)
                + (int) ($counts[TicketStatus::Completed->value] ?? 0),
            'rejected_tickets' => (int) ($counts[TicketStatus::Rejected->value] ?? 0),
            'completed_tickets' => (int) ($counts[TicketStatus::Completed->value] ?? 0),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function forAdminLevel1(User $user): array
    {
        $recent = TicketStatusHistory::query()
            ->with(['ticket:id,title,status', 'actor:id,name'])
            ->where('actor_id', $user->id)
            ->latest('created_at')
            ->limit(10)
            ->get()
            ->map(fn (TicketStatusHistory $history) => [
                'ticket_id' => $history->ticket_id,
                'title' => $history->ticket?->title,
                'action' => $history->action?->value,
                'to_status' => $history->to_status?->value,
                'created_at' => $history->created_at,
            ]);

        return [
            'role' => $user->role->value,
            'pending_level_1' => Ticket::query()->where('status', TicketStatus::PendingLevel1)->count(),
            'recently_processed' => $recent,
            'approval_statistics' => [
                'approved' => TicketStatusHistory::query()
                    ->where('actor_id', $user->id)
                    ->where('action', ApprovalAction::Approve)
                    ->count(),
                'rejected' => TicketStatusHistory::query()
                    ->where('actor_id', $user->id)
                    ->where('action', ApprovalAction::Reject)
                    ->count(),
            ],
            'reporting' => $this->adminReporting(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function forAdminLevel2(): array
    {
        $deliveryCounts = ExternalDelivery::query()
            ->select('status', DB::raw('count(*) as aggregate'))
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return [
            'role' => UserRole::AdminLevel2->value,
            'pending_level_2' => Ticket::query()->where('status', TicketStatus::PendingLevel2)->count(),
            'external_service_status' => [
                'pending' => (int) ($deliveryCounts[ExternalDeliveryStatus::Pending->value] ?? 0),
                'processing' => (int) ($deliveryCounts[ExternalDeliveryStatus::Processing->value] ?? 0),
                'sent' => (int) ($deliveryCounts[ExternalDeliveryStatus::Sent->value] ?? 0),
                'failed' => (int) ($deliveryCounts[ExternalDeliveryStatus::Failed->value] ?? 0),
            ],
            'failed_deliveries' => ExternalDelivery::query()
                ->with('ticket:id,title,status')
                ->where('status', ExternalDeliveryStatus::Failed)
                ->latest('updated_at')
                ->limit(10)
                ->get()
                ->map(fn (ExternalDelivery $delivery) => [
                    'ticket_id' => $delivery->ticket_id,
                    'title' => $delivery->ticket?->title,
                    'attempts' => $delivery->attempts,
                    'next_retry_at' => $delivery->next_retry_at,
                    'last_error' => $delivery->last_error,
                ]),
            'retry_statistics' => [
                'awaiting_retry' => ExternalDelivery::query()
                    ->where('status', ExternalDeliveryStatus::Failed)
                    ->whereNotNull('next_retry_at')
                    ->count(),
                'average_attempts' => round((float) ExternalDelivery::query()->avg('attempts'), 2),
            ],
            'reporting' => $this->adminReporting(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function adminReporting(): array
    {
        $byStatus = Ticket::query()
            ->select('status', DB::raw('count(*) as aggregate'))
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $approvalExpression = DB::connection()->getDriverName() === 'sqlite'
            ? 'AVG((julianday(ticket_status_histories.created_at) - julianday(tickets.created_at)) * 86400) as avg_seconds'
            : 'AVG(TIMESTAMPDIFF(SECOND, tickets.created_at, ticket_status_histories.created_at)) as avg_seconds';

        $approvalSeconds = TicketStatusHistory::query()
            ->where('action', ApprovalAction::Approve)
            ->join('tickets', 'tickets.id', '=', 'ticket_status_histories.ticket_id')
            ->selectRaw($approvalExpression)
            ->value('avg_seconds');

        $sent = ExternalDelivery::query()->where('status', ExternalDeliveryStatus::Sent)->count();
        $failed = ExternalDelivery::query()->where('status', ExternalDeliveryStatus::Failed)->count();
        $attempted = $sent + $failed;

        $averageDelivery = ExternalDelivery::query()
            ->whereNotNull('sent_at')
            ->selectRaw('AVG('.($this->secondsDiffExpression('created_at', 'sent_at')).') as avg_seconds')
            ->value('avg_seconds');

        return [
            'total_tickets' => Ticket::query()->count(),
            'tickets_by_status' => $byStatus,
            'average_approval_processing_seconds' => $approvalSeconds !== null ? round((float) $approvalSeconds, 2) : null,
            'external_success_rate' => $attempted > 0 ? round(($sent / $attempted) * 100, 2) : null,
            'external_failure_rate' => $attempted > 0 ? round(($failed / $attempted) * 100, 2) : null,
            'average_delivery_seconds' => $averageDelivery !== null ? round((float) $averageDelivery, 2) : null,
        ];
    }

    private function secondsDiffExpression(string $from, string $to): string
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            return '(julianday('.$to.') - julianday('.$from.')) * 86400';
        }

        return 'TIMESTAMPDIFF(SECOND, '.$from.', '.$to.')';
    }
}
