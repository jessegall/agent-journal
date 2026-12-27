<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Plugins\Mcp\Tools\ApprovePluginReleaseTool;
use Domain\Plugins\Mcp\Tools\CreatePluginProposalTool;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\ProposesPlugins;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(CreatePluginProposalTool::class)]
final class CreatePluginProposalToolTest extends PluginPageTestCase
{
    use ProposesPlugins;

    public function test_an_agent_is_told_that_its_user_decides(): void
    {
        $this->agentIn($this->projectWithCheckout());

        $this->importFolder('1.0.0');

        $this->propose(['source' => 'folder', 'location' => '1.0.0'])
            ->assertHasNoErrors()
            ->assertSee(__('plugins.mcp.tools.propose.made'));
    }

    public function test_the_tools_of_an_owner_tell_an_agent_to_propose_it(): void
    {
        $this->agentIn($this->projectWithCheckout());

        $release = $this->proposedImport('1.0.0')->getRelease();

        $this->asActor($this->agent, static function () use ($release): void {
            JournalServer::tool(ApprovePluginReleaseTool::class, [
                'plugin' => $release->plugin_id,
                'release' => $release->id,
                'reviewedDigest' => $release->digest,
            ])->assertHasErrors([__('plugins.refused.owner_only')]);
        });

        $this->assertTrue($release->refresh()->isStaged());
    }
}
