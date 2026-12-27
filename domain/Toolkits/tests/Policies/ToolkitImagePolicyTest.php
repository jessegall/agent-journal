<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Policies;

use Domain\Core\Agents\Tests\Support\AssertsRecordOwners;
use Domain\Toolkits\Mcp\Tools\DeleteToolkitImageTool;
use Domain\Toolkits\Mcp\Tools\SaveCustomToolTool;
use Domain\Toolkits\Mcp\Tools\UpdateToolkitImageTool;
use Domain\Toolkits\Policies\ToolkitImagePolicy;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Domain\Toolkits\Tests\Support\UsesTestCatalogues;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ToolkitImagePolicy::class)]
final class ToolkitImagePolicyTest extends EngineTestCase
{
    use AssertsRecordOwners;
    use SeedsToolkitImages;
    use UsesTestCatalogues;

    public function test_an_image_is_changed_by_its_owners_and_the_agents_below_them(): void
    {
        $this->assertPassedDown(UpdateToolkitImageTool::class, fn (): array => [
            'image' => $this->createImage('Web tools')->id,
            'name' => 'More web tools',
        ]);
    }

    public function test_an_agent_deletes_no_image_of_another(): void
    {
        $this->assertRefusesStrangers(
            DeleteToolkitImageTool::class,
            fn (): array => ['image' => $this->createImage('Web tools')->id],
        );
    }

    public function test_an_agent_puts_no_tool_in_an_image_of_another(): void
    {
        $this->assertRefusesStrangers(SaveCustomToolTool::class, fn (): array => $this->customTool());
    }

    public function test_an_agent_changes_no_custom_toolkit_of_another_through_an_image_of_its_own(): void
    {
        $this->actor();

        $owner = $this->agentActor();
        $stranger = $this->agentActor();

        $this->useToolOf(SaveCustomToolTool::class, $owner, $this->asActor($owner, $this->customTool(...)))
            ->assertHasNoErrors();

        $change = [...$this->asActor($stranger, $this->customTool(...)), 'toolkit' => 'rsync-toolkit'];

        $this->useToolOf(SaveCustomToolTool::class, $stranger, $change)->assertHasErrors([$owner->name()]);

        $this->assertSame(1, $this->entryWithKey('rsync-toolkit')->version);
    }

    /**
     * A tool of a few lines for a new image of who acts.
     *
     * @return array<string, string>
     */
    private function customTool(): array
    {
        return [
            'image' => $this->createImage('Web tools')->id,
            'name' => 'rsync',
            'lines' => 'RUN apt-get update && apt-get install -y --no-install-recommends rsync',
            'check' => 'rsync --version',
        ];
    }
}
