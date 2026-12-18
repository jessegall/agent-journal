<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Profiles\Exceptions\ProfileRefused;
use Domain\Profiles\Mcp\Tools\SaveToolkitSelectionTool;
use Domain\Profiles\Tests\Support\SavesToolkitChoices;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\UsesTestCatalogs;
use Override;

#[ToolTest(SaveToolkitSelectionTool::class)]
final class SaveToolkitSelectionToolTest extends EngineTestCase
{
    use SavesToolkitChoices;
    use SeedsProfiles;
    use SeedsToolkitEntries;
    use UsesTestCatalogs;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->useDockerStandIn();
        $this->importCatalogue('two-steps');
        $this->observeTarget('claude');
    }

    public function test_an_agent_puts_toolkits_on_the_image_of_a_profile_by_its_number(): void
    {
        $profile = $this->profile(['name' => 'Researcher']);

        JournalServer::tool(SaveToolkitSelectionTool::class, [
            'profile' => $profile->number,
            'version' => 0,
            'toolkits' => [
                'demo-kit',
            ],
        ])->assertHasNoErrors();

        $this->assertSame(['demo-kit'], $this->selectionOf($profile)->arrangement);
        $this->assertCount(1, $this->buildsOf($profile));

        JournalServer::tool(SaveToolkitSelectionTool::class, [
            'profile' => $profile->number,
            'version' => 0,
            'toolkits' => [],
        ])
            ->assertHasErrors([ProfileRefused::toolkitsStale()->getMessage()]);
    }
}
