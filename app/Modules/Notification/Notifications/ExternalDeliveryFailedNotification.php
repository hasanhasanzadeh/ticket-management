<?php

namespace App\Modules\Notification\Notifications;

use App\Modules\Notification\Application\Data\TicketNotificationData;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ExternalDeliveryFailedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public TicketNotificationData $ticket,
        public string $errorMessage,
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
            ->subject('Ticket delivery failed')
            ->line('Ticket "'.$this->ticket->title.'" could not be delivered to the external service.')
            ->line('The system will retry automatically.');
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
            'error' => $this->errorMessage,
            'event' => 'external_delivery_failed',
        ];
    }
}
