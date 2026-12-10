<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Mcp;

use App\Support\Data\RecordIdentity;
use Domain\Plans\Commands\RecordPhaseVerification\RecordPhaseVerificationCommand;
use Domain\Plans\Mcp\Tools\RecordPhaseVerificationTool;
use Domain\Plans\PlansDomain;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Domain\Plans\Tests\Fixtures\TestPlan;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * An agent records the result receipt that proves a phase's check.
 */
#[TestsMcpTool(RecordPhaseVerificationTool::class)]
final class RecordPhaseVerificationToolTest extends McpToolEntryTestCase
{
    private const string RUN = '01jr0n00000000000000000001';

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
            ->arguments([
                'phase_id' => $phase->id,
                'run_id' => self::RUN,
                'receipt_id' => self::RECEIPT,
                'request_key' => 'phase-verification-1',
            ])
            ->reply(
                RecordPhaseVerificationCommand::class,
                new RecordIdentity('plans.phase-verification', 'verification-1'),
            )
            ->expects(RecordPhaseVerificationCommand::class, [
                'phaseId' => $phase->id,
                'runId' => self::RUN,
                'receiptId' => self::RECEIPT,
            ]);
    }
}
