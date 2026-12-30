<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use Domain\Plans\Commands\WithdrawApprovalsOfRecord\WithdrawApprovalsOfRecordCommand;
use Domain\Plans\Models\AheadApproval;
use Domain\Plans\Tests\Support\SeedsApprovals;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WithdrawApprovalsOfRecordCommand::class)]
final class WithdrawApprovalsOfRecordTest extends EngineTestCase
{
    use SeedsApprovals;

    public function test_every_yes_about_the_record_is_taken_back(): void
    {
        $subject = $this->record();

        $this->yesTo($subject);

        $this->dispatch(new WithdrawApprovalsOfRecordCommand($subject));

        $this->assertTrue(AheadApproval::query()->sole()->isWithdrawn());
    }
}
