<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Toolkits\Commands\ChooseAgentImage\ChooseAgentImageCommand;
use Domain\Toolkits\Commands\DeleteToolkitImage\DeleteToolkitImageCommand;
use Domain\Toolkits\Commands\UpdateToolkitImage\UpdateToolkitImageCommand;
use Domain\Toolkits\Data\UpdateToolkitImageData;
use Domain\Toolkits\Enums\ImageStatus;
use Domain\Toolkits\Events\ToolkitImageUpdated;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Domain\Toolkits\Tests\Support\UsesTestCatalogues;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateToolkitImageCommand::class)]
final class UpdateToolkitImageTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsToolkitImages;
    use UsesTestCatalogues;

    public function test_a_rename_and_new_toolkits_save_at_once_without_a_build(): void
    {
        $this->actor();

        $image = $this->createImage('Web tools', ['search']);

        $this->recordEvents();

        $this->dispatch(new UpdateToolkitImageCommand($image->id, UpdateToolkitImageData::new('Data tools')));
        $this->changeToolkits($image, ['search', 'python-toolkit']);

        $stored = $this->storedImage($image);

        $this->assertSame('Data tools', $stored->name);
        $this->assertSame(['search', 'python-toolkit'], $stored->toolkits);
        $this->assertTrue($stored->status->is(ImageStatus::NotBuilt));
        $this->assertTrue($stored->isChanged());
        $this->assertSame(2, $stored->version);
        $this->assertRaisedTimes(ToolkitImageUpdated::class, 2);
    }

    public function test_an_agent_only_adds_built_in_toolkits_to_an_image_agents_start_on(): void
    {
        $this->actor();
        $this->importCatalogue('two-steps');

        $image = $this->createBuiltImage('Agents');
        $agent = $this->agentActor();

        $this->dispatch(new ChooseAgentImageCommand($image->id, $agent->actorId()));

        $stored = $this->storedImageOf($image->id);
        $own = $this->createImage('Own');
        $add = new UpdateToolkitImageCommand($stored->id, UpdateToolkitImageData::new(toolkits: ['demo-kit']));
        $remove = new UpdateToolkitImageCommand($stored->id, UpdateToolkitImageData::new(toolkits: []));

        $this->asActor($agent, fn () => $this->dispatch($add));

        $this->assertSame(['demo-kit'], $this->storedImageOf($stored->id)->toolkits);
        $this->assertThrows(fn () => $this->asActor($agent, fn () => $this->dispatch($remove)), ToolkitRefused::class);
        $this->assertThrows(
            fn () => $this->asActor($agent, fn () => $this->dispatch(new DeleteToolkitImageCommand($stored->id))),
            ToolkitRefused::class,
        );
        $this->assertSame([], $this->storedImage($own)->toolkits);

        // Naming a version, of what it holds or of what is added, is no adding of a built-in toolkit.
        foreach ([['demo-kit@1'], ['demo-kit', 'demo-kit@1']] as $versioned) {
            $pin = new UpdateToolkitImageCommand($stored->id, UpdateToolkitImageData::new(toolkits: $versioned));

            $this->assertThrows(fn () => $this->asActor($agent, fn () => $this->dispatch($pin)), ToolkitRefused::class);
        }
    }
}
