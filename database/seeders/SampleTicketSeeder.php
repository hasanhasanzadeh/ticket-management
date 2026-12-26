<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Approval\Domain\Enums\ApprovalAction;
use App\Modules\Approval\Domain\Models\TicketStatusHistory;
use App\Modules\Ticket\Domain\Enums\TicketStatus;
use App\Modules\Ticket\Domain\Models\Ticket;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class SampleTicketSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::query()->where('email', 'test@example.com')->first();

        if ($user === null) {
            return;
        }

        $this->seedTicket(
            user: $user,
            title: 'Laptop charger replacement',
            description: 'The current charger no longer powers the laptop.',
            status: TicketStatus::PendingLevel1,
        );

        $this->seedTicket(
            user: $user,
            title: 'VPN access request',
            description: 'Need VPN access for the finance reporting tool.',
            status: TicketStatus::PendingLevel2,
        );
    }

    private function seedTicket(User $user, string $title, string $description, TicketStatus $status): void
    {
        $existing = Ticket::query()
            ->where('user_id', $user->id)
            ->where('title', $title)
            ->first();

        if ($existing !== null) {
            return;
        }

        $path = 'tickets/'.$user->id.'/sample-'.str($title)->slug().'.pdf';
        Storage::disk('local')->put($path, "%PDF-1.4\n% Sample ticket attachment\n");

        $ticket = new Ticket;
        $ticket->fill([
            'user_id' => $user->id,
            'title' => $title,
            'description' => $description,
            'attachment' => $path,
            'attachment_original_name' => 'sample.pdf',
            'attachment_mime' => 'application/pdf',
            'attachment_size' => Storage::disk('local')->size($path),
        ]);
        $ticket->status = $status;
        $ticket->external_attempts = 0;
        $ticket->save();

        TicketStatusHistory::query()->create([
            'ticket_id' => $ticket->id,
            'actor_id' => $user->id,
            'from_status' => null,
            'to_status' => TicketStatus::PendingLevel1,
            'action' => ApprovalAction::Created,
            'reason' => null,
        ]);

        if ($status === TicketStatus::PendingLevel2) {
            $admin = User::query()->where('email', 'admin1@example.com')->first();

            TicketStatusHistory::query()->create([
                'ticket_id' => $ticket->id,
                'actor_id' => $admin?->id,
                'from_status' => TicketStatus::PendingLevel1,
                'to_status' => TicketStatus::PendingLevel2,
                'action' => ApprovalAction::Approve,
                'reason' => null,
            ]);
        }
    }
}
