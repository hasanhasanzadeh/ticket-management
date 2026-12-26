<?php

namespace App\Modules\ExternalService\Infrastructure\Console;

use App\Modules\ExternalService\Domain\Enums\ExternalDeliveryStatus;
use App\Modules\ExternalService\Domain\Models\ExternalDelivery;
use App\Modules\ExternalService\Infrastructure\Jobs\SendTicketToExternalServiceJob;
use Illuminate\Console\Command;

class DispatchDueExternalDeliveriesCommand extends Command
{
    protected $signature = 'tickets:dispatch-due-deliveries';

    protected $description = 'Dispatch due or stale external ticket deliveries for processing';

    public function handle(): int
    {
        $staleBefore = now()->subMinutes((int) config('external_service.stale_lock_minutes', 10));

        ExternalDelivery::query()
            ->where(function ($query) use ($staleBefore): void {
                $query->where(function ($due): void {
                    $due->whereIn('status', [
                        ExternalDeliveryStatus::Pending,
                        ExternalDeliveryStatus::Failed,
                    ])->where(function ($retry): void {
                        $retry->whereNull('next_retry_at')
                            ->orWhere('next_retry_at', '<=', now());
                    });
                })->orWhere(function ($stale) use ($staleBefore): void {
                    $stale->where('status', ExternalDeliveryStatus::Processing)
                        ->where('locked_at', '<=', $staleBefore);
                });
            })
            ->orderBy('id')
            ->each(function (ExternalDelivery $delivery): void {
                SendTicketToExternalServiceJob::dispatch($delivery->ticket_id);
            });

        $this->info('Due external deliveries have been dispatched.');

        return self::SUCCESS;
    }
}
