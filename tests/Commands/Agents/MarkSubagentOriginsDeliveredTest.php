<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\MarkSubagentOriginsDelivered\MarkSubagentOriginsDeliveredCommand;
use App\Agents\Enums\SubagentOriginType;
use App\Agents\Models\SubagentOrigin;
use App\Profiles\Data\DelegationPolicy;
use App\Profiles\Data\ProfileBase;
use Tests\Fixtures\Profiles\TestProposals;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * A handed-in turn's delegated work counts as delivered: the brief's origin among its work keys is marked, and keys
 * of other work change nothing.
 */
#[TestsCommand(MarkSubagentOriginsDeliveredCommand::class)]
final class MarkSubagentOriginsDeliveredTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['agent_stacks', 'command_receipts'];

    public function test_the_briefs_origin_is_marked_and_other_work_is_left_alone(): void
    {
        $lead = TestProposals::profile('lead', ProfileBase::agent(), delegation: new DelegationPolicy(['read-only-helper']));
        $this->journal->owner()->activatedProfile(TestProposals::of($lead))->installInboxes()->agent('Lead', 'lead')
            ->delegatedJob('Lead', 'Reader', 'Read the code.');
        $key = SubagentOriginType::Brief->keyFor($this->journal->jobOf('Reader')->id);

        $this->journal->runAs('Reader', new MarkSubagentOriginsDeliveredCommand([$key, 'message:1']));

        $this->assertTrue(SubagentOrigin::findWithKey($key)?->isDelivered());
    }
}
