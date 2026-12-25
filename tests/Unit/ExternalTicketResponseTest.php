<?php

namespace Tests\Unit;

use App\Modules\ExternalService\Application\DTOs\ExternalTicketResponse;
use PHPUnit\Framework\TestCase;

class ExternalTicketResponseTest extends TestCase
{
    public function test_success_response_exposes_reference(): void
    {
        $response = ExternalTicketResponse::success(200, ['reference' => 'EXT-1'], 'EXT-1');

        $this->assertTrue($response->successful);
        $this->assertSame('EXT-1', $response->reference);
        $this->assertFalse($response->transportFailure);
    }

    public function test_transport_failure_has_no_http_status(): void
    {
        $response = ExternalTicketResponse::transportFailure('Connection timed out.');

        $this->assertFalse($response->successful);
        $this->assertNull($response->httpStatus);
        $this->assertTrue($response->transportFailure);
    }
}
