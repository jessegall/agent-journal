<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Support;

use Domain\Toolkits\Models\ToolkitImageProposal;
use Domain\Toolkits\Support\WaitingImageProposalSource;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\ReadsWaitingRecords;

#[TestSubject(WaitingImageProposalSource::class)]
final class WaitingImageProposalSourceTest extends EngineTestCase
{
    use ProposesImageTools;
    use ReadsWaitingRecords;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
    }

    public function test_a_proposed_tool_waits_for_a_user_and_never_for_an_agent(): void
    {
        $user = $this->actor();
        $image = $this->createImage('Web tools');
        $agent = $this->agentActor();
        $this->propose($agent, $image);

        [$waiting] = $this->waitingFor($user, ToolkitImageProposal::class);

        $this->assertSame(route('toolkits.images.show', $image->id), $waiting->address);
        $this->assertSame([], $this->waitingFor($agent, ToolkitImageProposal::class));
    }
}
