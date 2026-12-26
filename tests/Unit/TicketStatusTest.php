<?php

namespace Tests\Unit;

use App\Modules\Ticket\Domain\Enums\TicketStatus;
use App\Modules\User\Domain\Enums\UserRole;
use LogicException;
use PHPUnit\Framework\TestCase;

class TicketStatusTest extends TestCase
{
    public function test_level_1_admin_can_review_only_pending_level_1_tickets(): void
    {
        $this->assertTrue(TicketStatus::PendingLevel1->canBeReviewedBy(UserRole::AdminLevel1));
        $this->assertFalse(TicketStatus::PendingLevel2->canBeReviewedBy(UserRole::AdminLevel1));
        $this->assertFalse(TicketStatus::PendingLevel1->canBeReviewedBy(UserRole::User));
    }

    public function test_level_2_admin_can_review_only_pending_level_2_tickets(): void
    {
        $this->assertTrue(TicketStatus::PendingLevel2->canBeReviewedBy(UserRole::AdminLevel2));
        $this->assertFalse(TicketStatus::PendingLevel1->canBeReviewedBy(UserRole::AdminLevel2));
    }

    public function test_approval_advances_the_ticket_through_the_workflow(): void
    {
        $this->assertSame(TicketStatus::PendingLevel2, TicketStatus::PendingLevel1->nextAfterApproval());
        $this->assertSame(TicketStatus::PendingWebService, TicketStatus::PendingLevel2->nextAfterApproval());
    }

    public function test_completed_ticket_cannot_advance_after_approval(): void
    {
        $this->expectException(LogicException::class);

        TicketStatus::Completed->nextAfterApproval();
    }
}
