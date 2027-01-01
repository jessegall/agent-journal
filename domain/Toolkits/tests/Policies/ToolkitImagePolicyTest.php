<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Policies;

use Domain\Core\Agents\Tests\Support\AssertsRecordOwners;
use Domain\Toolkits\Mcp\Tools\DeleteToolkitImageTool;
use Domain\Toolkits\Mcp\Tools\SaveCustomToolTool;
use Domain\Toolkits\Mcp\Tools\UpdateToolkitImageTool;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Models\ToolkitImageProposal;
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

    public function test_an_agent_only_proposes_a_tool_for_an_image_of_another(): void
    {
        $this->actor();

        $owner = $this->agentActor();
        $stranger = $this->agentActor();
        $proposed = $this->asActor($owner, $this->customTool(...));

        $this->useToolOf(SaveCustomToolTool::class, $stranger, $proposed)->assertHasNoErrors();

        $proposal = ToolkitImageProposal::query()->sole();

        $this->assertSame([$proposed['image'], $stranger->actorId()], [$proposal->image_id, $proposal->actor_id]);
        $this->assertSame([], ToolkitImage::query()->findOrFail($proposed['image'])->asResource()->toolkits);
        $this->assertFalse(ToolkitEntry::query()->withKeys(['rsync'])->exists());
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
            'reason' => 'The build copies files with rsync.',
        ];
    }
}
