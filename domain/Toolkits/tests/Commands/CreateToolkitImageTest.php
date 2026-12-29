<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use Domain\Toolkits\Commands\CreateToolkitImage\CreateToolkitImageCommand;
use Domain\Toolkits\Enums\ImageStatus;
use Domain\Toolkits\Events\ToolkitImageCreated;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateToolkitImageCommand::class)]
final class CreateToolkitImageTest extends EngineTestCase
{
    use SeedsToolkitImages;

    public function test_an_image_is_made_under_its_name_and_not_built(): void
    {
        $this->actor();

        $this->recordEvents();

        $image = $this->createImage('Web tools', ['search']);

        $this->assertSame('Web tools', $image->name);
        $this->assertSame(['search'], $image->toolkits);
        $this->assertTrue($image->status->is(ImageStatus::NotBuilt));
        $this->assertTrue($image->liveDigest->isEmpty());
        $this->assertRaised(ToolkitImageCreated::class);
    }

    public function test_a_second_image_made_with_the_button_is_numbered(): void
    {
        $this->actor();

        $new = __('toolkits.images_page.new_name');

        $names = [
            $this->createImage($new, ['search'])->name,
            $this->createImage($new, ['search'])->name,
            $this->createImage($new, ['search'])->name,
        ];

        $this->assertSame([$new, "{$new} 2", "{$new} 3"], $names);
    }

    public function test_an_image_without_a_name_is_refused(): void
    {
        $this->actor();

        $this->assertThrows(fn () => $this->createImage('  '), ValidationException::class);
    }
}
