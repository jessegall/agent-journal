<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Mcp\JournalServer;
use Domain\Integrations\Mcp\Tools\ReadIntegrationProposalTool;
use Domain\Integrations\Tests\Support\SeedsProposals;
use Laravel\Mcp\Server\Testing\TestResponse;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadIntegrationProposalTool::class)]
final class ReadIntegrationProposalToolTest extends EngineTestCase
{
    use SeedsProposals;

    public function test_the_agent_reads_how_far_its_own_proposal_is_and_no_one_elses(): void
    {
        $proposal = $this->proposal();

        $this->readAs($this->agent, $proposal->id)->assertSee('"state":"waiting"');

        $this->travel(8)->days();

        $this->readAs($this->agent, $proposal->id)->assertSee('"state":"expired"');
        $this->readAs($this->newActor(), $proposal->id)->assertHasErrors([__('core.policy.unavailable')]);
    }

    /**
     * What the actor reads of the proposal.
     */
    private function readAs(Actor $actor, string $proposalId): TestResponse
    {
        return $this->asActor($actor, static fn (): TestResponse => JournalServer::tool(
            ReadIntegrationProposalTool::class,
            ['proposal' => $proposalId],
        ));
    }
}
