<?php

namespace App\Modules\Ticket\Application\Actions;

use App\Modules\Approval\Domain\Enums\ApprovalAction;
use App\Modules\Approval\Domain\Models\TicketStatusHistory;
use App\Modules\Ticket\Application\DTOs\CreateTicketData;
use App\Modules\Ticket\Application\Services\AttachmentInspector;
use App\Modules\Ticket\Domain\Contracts\TicketRepositoryInterface;
use App\Modules\Ticket\Domain\Enums\TicketStatus;
use App\Modules\Ticket\Domain\Events\TicketCreated;
use App\Modules\Ticket\Domain\Models\Ticket;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CreateTicketAction
{
    public function __construct(
        private TicketRepositoryInterface $tickets,
        private AttachmentInspector $inspector,
    ) {}

    public function handle(CreateTicketData $data): Ticket
    {
        $detected = $this->inspector->detect($data->attachment);
        $extension = $detected['extension'] ?? 'bin';
        $mime = $detected['mime'] ?? (string) $data->attachment->getMimeType();
        $storedName = Str::uuid()->toString().'.'.$extension;
        $directory = 'tickets/'.$data->userId;
        $path = $data->attachment->storeAs($directory, $storedName, 'local');

        try {
            $ticket = DB::transaction(function () use ($data, $path, $mime): Ticket {
                $ticket = $this->tickets->create([
                    'user_id' => $data->userId,
                    'title' => $data->title,
                    'description' => $data->description,
                    'attachment' => $path,
                    'attachment_original_name' => $data->attachment->getClientOriginalName(),
                    'attachment_mime' => $mime,
                    'attachment_size' => $data->attachment->getSize() ?: 0,
                ]);

                TicketStatusHistory::query()->create([
                    'ticket_id' => $ticket->id,
                    'actor_id' => $data->userId,
                    'from_status' => null,
                    'to_status' => TicketStatus::PendingLevel1,
                    'action' => ApprovalAction::Created,
                    'reason' => null,
                ]);

                return $ticket;
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }

        TicketCreated::dispatch($ticket->fresh(['user']));

        return $ticket->fresh(['user']);
    }
}
