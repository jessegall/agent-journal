<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Profiles\Mcp\Tools\IndexToolkitImagesTool;
use Domain\Profiles\Tests\Support\SavesToolkitChoices;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\UsesTestCatalogs;
use Override;

#[ToolTest(IndexToolkitImagesTool::class)]
final class IndexToolkitImagesToolTest extends EngineTestCase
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

    public function test_the_image_of_a_profile_comes_with_its_toolkits_its_version_and_its_state(): void
    {
        $profile = $this->profile(['name' => 'Researcher']);

        $this->saveKits($profile, 0, ['demo-kit@1']);

        JournalServer::tool(IndexToolkitImagesTool::class, [])
            ->assertSee([
                '"baseCommands":[',
                "\"profile\":{$profile->number}",
                '"toolkits":["demo-kit@1"]',
                '"state":"ready"',
                '"version":1',
            ]);
    }
}
