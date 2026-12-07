<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Mcp;

use App\Support\Data\RecordIdentity;
use Domain\Plans\Commands\RecordPhaseCheck\RecordPhaseCheckCommand;
use Domain\Plans\Mcp\Tools\RecordPhaseCheckTool;
use Domain\Plans\PlansDomain;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Domain\Plans\Tests\Fixtures\TestPlan;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\McpToolEntryTestCase;
use Tests\Support\Entries\ToolCall;
use Tests\Support\Seeding\TestJournal;

/**
 * An agent records the result receipt that proves a phase's check.
 */
#[TestsMcpTool(RecordPhaseCheckTool::class)]
final class RecordPhaseCheckToolTest extends McpToolEntryTestCase
{
    private const string RECEIPT = '01jrece0pt0000000000000001';

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(PlansDomain::class);
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Planner');

        $phase = $journal->fixtures(
            PlanFixtureBuilder::class,
        )->plan('Release')->withPlan('Release', fn (TestPlan $plan) => $plan
            ->addPhase('Design'))->phaseCalled('Design');

        return ToolCall::by($start)
            ->arguments(['phase_id' => $phase->id, 'receipt_id' => self::RECEIPT, 'request_key' => 'phase-check-1'])
            ->reply(RecordPhaseCheckCommand::class, new RecordIdentity('plans.phase-check', 'check-1'))
            ->expects(RecordPhaseCheckCommand::class, ['phaseId' => $phase->id, 'receiptId' => self::RECEIPT]);
    }
}
