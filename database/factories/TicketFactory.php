<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Ticket\Domain\Enums\TicketStatus;
use App\Modules\Ticket\Domain\Models\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    protected $model = Ticket::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'attachment' => 'tickets/sample.pdf',
            'attachment_original_name' => 'sample.pdf',
            'attachment_mime' => 'application/pdf',
            'attachment_size' => 1024,
            'status' => TicketStatus::PendingLevel1,
            'external_attempts' => 0,
        ];
    }

    public function pendingLevel2(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TicketStatus::PendingLevel2,
        ]);
    }

    public function pendingWebService(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TicketStatus::PendingWebService,
        ]);
    }
}
