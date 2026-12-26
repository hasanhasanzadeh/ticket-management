<?php

namespace Tests\Feature\ExternalService;

use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class FakeExternalServiceTest extends TestCase
{
    public function test_fake_endpoint_returns_404_when_disabled(): void
    {
        Config::set('external_service.fake_endpoint_enabled', false);

        $this->postJson('/api/internal/fake-external-tickets', [
            'ticket_id' => 1,
        ])->assertNotFound();
    }

    public function test_success_mode_returns_200_with_reference(): void
    {
        Config::set('external_service.fake_mode', 'success');

        $this->postJson('/api/internal/fake-external-tickets', [
            'ticket_id' => 15,
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('ticket_id', 15)
            ->assertJsonStructure(['reference']);
    }

    public function test_failure_mode_returns_500(): void
    {
        Config::set('external_service.fake_mode', 'http_500');

        $this->postJson('/api/internal/fake-external-tickets', [
            'ticket_id' => 15,
        ])->assertStatus(500)
            ->assertJsonPath('success', false);
    }

    public function test_random_mode_returns_success_or_server_error(): void
    {
        Config::set('external_service.fake_mode', 'random');

        $statuses = collect(range(1, 40))
            ->map(fn () => $this->postJson('/api/internal/fake-external-tickets', [
                'ticket_id' => 15,
            ])->status())
            ->unique()
            ->sort()
            ->values();

        $this->assertTrue($statuses->contains(200));
        $this->assertTrue($statuses->contains(500));
        $this->assertEqualsCanonicalizing([200, 500], $statuses->all());
    }
}
