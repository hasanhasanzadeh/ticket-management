<?php

namespace App\Modules\ExternalService\Application\Services;

use App\Modules\Approval\Application\Services\TicketWorkflowService;
use App\Modules\Approval\Domain\Enums\ApprovalAction;
use App\Modules\ExternalService\Domain\Contracts\ExternalTicketGatewayInterface;
use App\Modules\ExternalService\Domain\Enums\ExternalDeliveryStatus;
use App\Modules\ExternalService\Domain\Events\ExternalDeliveryFailed;
use App\Modules\ExternalService\Domain\Events\ExternalDeliverySucceeded;
use App\Modules\ExternalService\Domain\Models\ExternalDelivery;
use App\Modules\ExternalService\Domain\Models\ExternalServiceLog;
use App\Modules\Ticket\Domain\Enums\TicketStatus;
use App\Modules\Ticket\Domain\Models\Ticket;
use Illuminate\Support\Facades\DB;

class ExternalTicketService
{
    public function __construct(
        private ExternalTicketGatewayInterface $gateway,
        private ExternalTicketPayloadFactory $payloadFactory,
        private PayloadSanitizer $sanitizer,
        private TicketWorkflowService $workflow,
    ) {}

    public function processTicket(int $ticketId): void
    {
        $delivery = $this->claim($ticketId);

        if ($delivery === null) {
            return;
        }

        $ticket = Ticket::query()->with('user:id,name,email')->findOrFail($ticketId);

        if ($ticket->status === TicketStatus::Completed && $delivery->status === ExternalDeliveryStatus::Sent) {
            return;
        }

        $payload = $this->payloadFactory->make($ticket);
        $response = $this->gateway->send($payload, $delivery->idempotency_key);

        DB::transaction(function () use ($delivery, $ticket, $payload, $response): void {
            $lockedDelivery = ExternalDelivery::query()->whereKey($delivery->id)->lockForUpdate()->firstOrFail();
            $lockedTicket = Ticket::query()->whereKey($ticket->id)->lockForUpdate()->firstOrFail();

            $attempt = $lockedDelivery->attempts + 1;

            ExternalServiceLog::query()->create([
                'ticket_id' => $lockedTicket->id,
                'attempt' => $attempt,
                'status' => $response->successful ? 'SUCCESS' : 'FAILED',
                'request_payload' => $this->sanitizer->sanitize($payload->toArray()),
                'response_payload' => $this->sanitizer->sanitize($response->body),
                'http_status' => $response->httpStatus,
                'error_message' => $response->errorMessage,
                'idempotency_key' => $lockedDelivery->idempotency_key,
            ]);

            $lockedDelivery->attempts = $attempt;
            $lockedTicket->external_attempts = $attempt;

            if ($response->successful) {
                $lockedDelivery->status = ExternalDeliveryStatus::Sent;
                $lockedDelivery->sent_at = now();
                $lockedDelivery->locked_at = null;
                $lockedDelivery->next_retry_at = null;
                $lockedDelivery->last_error = null;
                $lockedDelivery->save();

                $lockedTicket->external_sent_at = now();
                $lockedTicket->external_reference = $response->reference;
                $lockedTicket->next_retry_at = null;
                $this->workflow->recordExternalResult(
                    $lockedTicket,
                    TicketStatus::Completed,
                    ApprovalAction::ExternalSucceeded,
                );

                ExternalDeliverySucceeded::dispatch($lockedTicket->fresh(['user']));

                return;
            }

            $retryAt = now()->addHour();

            $lockedDelivery->status = ExternalDeliveryStatus::Failed;
            $lockedDelivery->locked_at = null;
            $lockedDelivery->next_retry_at = $retryAt;
            $lockedDelivery->last_error = $response->errorMessage;
            $lockedDelivery->save();

            $lockedTicket->next_retry_at = $retryAt;
            $this->workflow->recordExternalResult(
                $lockedTicket,
                TicketStatus::WebServiceFailed,
                ApprovalAction::ExternalFailed,
                $response->errorMessage,
            );

            ExternalDeliveryFailed::dispatch($lockedTicket->fresh(['user']), (string) $response->errorMessage);
        }, 3);
    }

    private function claim(int $ticketId): ?ExternalDelivery
    {
        return DB::transaction(function () use ($ticketId): ?ExternalDelivery {
            $delivery = ExternalDelivery::query()
                ->where('ticket_id', $ticketId)
                ->lockForUpdate()
                ->first();

            if ($delivery === null || $delivery->status === ExternalDeliveryStatus::Sent) {
                return null;
            }

            $staleBefore = now()->subMinutes((int) config('external_service.stale_lock_minutes', 10));
            $isDue = in_array($delivery->status, [ExternalDeliveryStatus::Pending, ExternalDeliveryStatus::Failed], true)
                && ($delivery->next_retry_at === null || $delivery->next_retry_at->lte(now()));
            $isStale = $delivery->status === ExternalDeliveryStatus::Processing
                && $delivery->locked_at !== null
                && $delivery->locked_at->lte($staleBefore);

            if (! $isDue && ! $isStale) {
                return null;
            }

            $delivery->status = ExternalDeliveryStatus::Processing;
            $delivery->locked_at = now();
            $delivery->save();

            return $delivery;
        }, 3);
    }
}
