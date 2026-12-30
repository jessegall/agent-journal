<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Mcp\JournalServer;
use Domain\Artifacts\Commands\ApproveDesignSystemRules\ApproveDesignSystemRulesCommand;
use Domain\Artifacts\Commands\ChooseJournalDesignSystem\ChooseJournalDesignSystemCommand;
use Domain\Artifacts\Data\ApproveRulesData;
use Domain\Artifacts\Data\ChooseSystemData;
use Domain\Artifacts\Mcp\Tools\IndexDesignSystemsTool;
use Domain\Artifacts\Tests\Support\SeedsDesignSystems;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Storage;
use Laravel\Mcp\Server\Testing\TestResponse;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(IndexDesignSystemsTool::class)]
final class IndexDesignSystemsToolTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsDesignSystems;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
    }

    public function test_an_agent_lists_the_chosen_systems_and_no_other(): void
    {
        $owner = $this->actingOwner();
        $agent = $this->agentActor();
        $artifactId = $this->systemOf($owner);
        $unchosen = $this->systemOf($owner);

        $this->listed($agent)->assertSee('"total":0')->assertDontSee($artifactId);

        $this->dispatch(new ChooseJournalDesignSystemCommand(ChooseSystemData::new($artifactId)));

        $this->listed($agent)
            ->assertSee([
                '"total":1',
                $artifactId,
                '"title":"Spoke"',
                '"defaultIn":["Journal"]',
                '"countsForYou":true',
                '"rulesApproved":false',
            ])
            ->assertDontSee([$unchosen, 'Button', '#2f6cc9']);

        $this->dispatch(new ApproveDesignSystemRulesCommand($artifactId, ApproveRulesData::new(1)));

        $this->listed($agent)->assertSee('"rulesApproved":true');
    }

    /**
     * Calls the tool as the actor.
     */
    private function listed(Actor $actor): TestResponse
    {
        return $this->asActor($actor, static fn (): TestResponse => JournalServer::tool(IndexDesignSystemsTool::class));
    }
}
