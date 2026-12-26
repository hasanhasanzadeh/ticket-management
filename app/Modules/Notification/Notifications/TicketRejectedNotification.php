<?php

namespace App\Modules\Notification\Notifications;

use App\Modules\Notification\Application\Data\TicketNotificationData;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketRejectedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public TicketNotificationData $ticket,
        public string $reason,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Ticket rejected')
            ->line('Ticket "'.$this->ticket->title.'" was rejected.')
            ->line('Reason: '.$this->reason);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'ticket_id' => $this->ticket->id,
            'title' => $this->ticket->title,
            'status' => $this->ticket->status,
            'reason' => $this->reason,
            'event' => 'ticket_rejected',
        ];
    }
}
