<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use Domain\Toolkits\Commands\UpdateToolkitImage\UpdateToolkitImageCommand;
use Domain\Toolkits\Data\UpdateToolkitImageData;
use Domain\Toolkits\Enums\ImageStatus;
use Domain\Toolkits\Events\ToolkitImageUpdated;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(UpdateToolkitImageCommand::class)]
final class UpdateToolkitImageTest extends EngineTestCase
{
    use SeedsToolkitImages;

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
}
