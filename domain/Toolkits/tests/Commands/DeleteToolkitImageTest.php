<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use Domain\Toolkits\Commands\DeleteToolkitImage\DeleteToolkitImageCommand;
use Domain\Toolkits\Events\ToolkitImageDeleted;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DeleteToolkitImageCommand::class)]
final class DeleteToolkitImageTest extends EngineTestCase
{
    use SeedsToolkitImages;

    public function test_an_image_nothing_picks_is_deleted(): void
    {
        $this->actor();

        $image = $this->createImage('Web tools', ['search']);
        $other = $this->createImage('Data tools');

        $this->recordEvents();

        $this->dispatch(new DeleteToolkitImageCommand($image->id));

        $this->assertSame([$other->id], ToolkitImage::query()->pluck('id')->all());
        $this->assertRaisedTimes(ToolkitImageDeleted::class, 1);
    }
}
