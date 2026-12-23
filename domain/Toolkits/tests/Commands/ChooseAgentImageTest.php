<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use Domain\Toolkits\Commands\ChooseAgentImage\ChooseAgentImageCommand;
use Domain\Toolkits\Commands\DeleteToolkitImage\DeleteToolkitImageCommand;
use Domain\Toolkits\Enums\ImageStatus;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Models\ToolkitImageChoice;
use Domain\Toolkits\Support\ToolkitChoiceReader;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ChooseAgentImageCommand::class)]
final class ChooseAgentImageTest extends EngineTestCase
{
    use SeedsToolkitImages;

    public function test_the_newest_choice_for_an_agent_holds_and_goes_with_its_image(): void
    {
        $this->actor();

        $agentId = $this->newActor()->actorId();
        $web = $this->createLiveImage('Web tools');
        $data = $this->createLiveImage('Data tools');

        $this->dispatch(new ChooseAgentImageCommand($web->id, $agentId));
        $this->dispatch(new ChooseAgentImageCommand($data->id, $agentId));

        $this->assertSame($data->id, $this->choices()->imageOfActor($agentId)->get()->id);
        $this->assertSame(1, ToolkitImageChoice::query()->count());

        $this->dispatch(new DeleteToolkitImageCommand($data->id));

        $this->assertTrue($this->choices()->imageOfActor($agentId)->isEmpty());
    }

    public function test_an_image_without_a_good_build_is_refused(): void
    {
        $this->actor();

        $image = $this->createImage('Web tools');
        $agentId = $this->newActor()->actorId();

        $this->assertThrows(
            fn () => $this->dispatch(new ChooseAgentImageCommand($image->id, $agentId)),
            ToolkitRefused::class,
            'Web tools',
        );

        $this->assertSame(0, ToolkitImageChoice::query()->count());
    }

    /**
     * Makes an image that had a good build.
     */
    private function createLiveImage(string $name): ToolkitImage
    {
        $image = $this->storedImage($this->createImage($name));

        $image->live_digest = str_repeat('a', 64);
        $image->status = ImageStatus::Ready;
        $image->save();

        return $image;
    }

    /**
     * Reads the image of an agent.
     */
    private function choices(): ToolkitChoiceReader
    {
        return $this->app->make(ToolkitChoiceReader::class);
    }
}
