<?php

declare(strict_types=1);

namespace Tests\Reads\Agents;

use App\Agents\Data\SubagentBranchData;
use App\Agents\Data\SubagentBranchInput;
use App\Agents\Data\SubagentSummaryData;
use App\Agents\Enums\SubagentStatus;
use App\Agents\Exceptions\SubagentReadRefused;
use App\Http\Loaders\Agents\SubagentBranchLoader;
use App\Profiles\Data\DelegationPolicy;
use App\Profiles\Data\ProfileBase;
use Tests\Fixtures\Profiles\TestProposals;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsRead;
use Tests\TestCase;

/**
 * A parent's branch lists its children oldest first with where each job stands and the badge of the page; a cursor
 * the journal did not seal for this read is refused.
 */
#[TestsRead(SubagentBranchLoader::class)]
final class SubagentBranchLoaderTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['agent_stacks', 'command_receipts'];

    protected function setUp(): void
    {
        parent::setUp();

        $lead = TestProposals::profile('lead', ProfileBase::agent(), delegation: new DelegationPolicy(['read-only-helper']));
        $this->journal->owner()->activatedProfile(TestProposals::of($lead))->installInboxes()->agent('Lead', 'lead')
            ->delegatedJob('Lead', 'Reader', 'Read the code.')
            ->delegatedJob('Lead', 'Checker', 'Check the tests.');
    }

    public function test_the_children_are_listed_oldest_first_with_their_standing(): void
    {
        $branch = $this->read(null);

        $this->assertSame(
            ['Reader', 'Checker'],
            array_map(fn (SubagentSummaryData $child) => $child->childName, $branch->children),
        );
        $this->assertNotSame(SubagentStatus::Reported, $branch->badge);
        $this->assertNull($branch->nextCursor);
    }

    public function test_a_cursor_the_journal_did_not_seal_is_refused(): void
    {
        $this->expectExceptionObject(SubagentReadRefused::foreignCursor());

        $this->read('not-a-cursor');
    }

    private function read(string|null $cursor): SubagentBranchData
    {
        $lead = $this->journal->agentCalled('Lead');
        $this->journal->actAs('Owner');

        return $this->app->make(SubagentBranchLoader::class)(SubagentBranchInput::validateAndCreate([
            'rootId' => $lead->id,
            'parentId' => $lead->id,
            'cursor' => $cursor,
        ]));
    }
}
