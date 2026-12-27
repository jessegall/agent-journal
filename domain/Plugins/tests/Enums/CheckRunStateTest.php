<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Enums;

use Domain\Plugins\Enums\CheckRunState;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Which check states have a report and which can be used as a complete result.
 */
#[TestSubject(CheckRunState::class)]
final class CheckRunStateTest extends EngineTestCase
{
    #[TestWith([CheckRunState::Queued, false, false])]
    #[TestWith([CheckRunState::Running, false, false])]
    #[TestWith([CheckRunState::Passed, true, true])]
    #[TestWith([CheckRunState::Findings, true, true])]
    #[TestWith([CheckRunState::Incomplete, true, false])]
    #[TestWith([CheckRunState::Failed, false, false])]
    #[TestWith([CheckRunState::Cancelled, false, false])]
    public function test_the_state_says_which_report_can_be_used(
        CheckRunState $state,
        bool $hasReport,
        bool $hasCompleteReport,
    ): void {
        $this->assertSame($hasReport, $state->hasReport());
        $this->assertSame($hasCompleteReport, $state->isOneOf(...CheckRunState::COMPLETE_REPORT_STATES));
    }
}
