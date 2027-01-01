<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Support;

use Domain\Toolkits\Commands\BuildToolkitImage\BuildToolkitImageCommand;
use Domain\Toolkits\Commands\CreateToolkitImage\CreateToolkitImageCommand;
use Domain\Toolkits\Commands\UpdateToolkitImage\UpdateToolkitImageCommand;
use Domain\Toolkits\Data\CreateToolkitImageData;
use Domain\Toolkits\Data\UpdateToolkitImageData;
use Domain\Toolkits\Enums\ImageStatus;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Resources\ToolkitImageResource;
use Illuminate\Database\Eloquent\Collection;
use Tests\Support\Attributes\WritesRecords;

/**
 * Makes, changes and builds images through their commands, and reads them and their builds back.
 */
trait SeedsToolkitImages
{
    /**
     * Makes an image of the toolkits, by their keys.
     *
     * @param  string  $name
     * @param  list<string>  $toolkits
     * @return ToolkitImageResource
     */
    protected function createImage(string $name, array $toolkits = []): ToolkitImageResource
    {
        return $this->dispatch(new CreateToolkitImageCommand(CreateToolkitImageData::new($name, $toolkits)));
    }

    /**
     * Gives the image these toolkits, without building it.
     *
     * @param  ToolkitImageResource  $image
     * @param  list<string>  $toolkits
     */
    protected function changeToolkits(ToolkitImageResource $image, array $toolkits): void
    {
        $this->dispatch(new UpdateToolkitImageCommand($image->id, UpdateToolkitImageData::new(toolkits: $toolkits)));
    }

    /**
     * Presses Build on the image.
     */
    protected function buildImage(ToolkitImageResource $image): void
    {
        $this->dispatch(new BuildToolkitImageCommand($image->id));
    }

    /**
     * Makes an image whose build is ready, without building it.
     */
    protected function createBuiltImage(string $name): ToolkitImage
    {
        return $this->keepAsBuilt($this->createImage($name));
    }

    /**
     * Stores the image as one whose build is ready.
     */
    protected function keepAsBuilt(ToolkitImageResource $image): ToolkitImage
    {
        $stored = $this->storedImage($image);

        $stored->live_digest = str_repeat('a', 64);
        $stored->status = ImageStatus::Ready;
        $stored->save();

        return $stored;
    }

    /**
     * Copies the built image as it is stored, so many images share its build.
     *
     * @param  ToolkitImageResource  $image
     * @param  int  $count
     * @return list<ToolkitImage> the copies
     */
    #[WritesRecords('more built images than a test has time to make through commands')]
    protected function seedCopiesOf(ToolkitImageResource $image, int $count): array
    {
        $stored = $this->storedImage($image);

        return array_map(static function (int $number) use ($stored): ToolkitImage {
            $copy = $stored->replicate();
            $copy->name = "{$stored->name} {$number}";

            $copy->save();

            return $copy;
        }, range(2, $count + 1));
    }

    /**
     * The image as it is stored now.
     */
    protected function storedImage(ToolkitImageResource $image): ToolkitImage
    {
        return $this->storedImageOf($image->id);
    }

    /**
     * The image of the id as it is stored now.
     */
    protected function storedImageOf(string $imageId): ToolkitImage
    {
        return ToolkitImage::query()->findOrFail($imageId);
    }

    /**
     * The builds of the image's last Build.
     *
     * @return Collection<int, ToolkitBuild>
     */
    protected function buildsOfImage(ToolkitImageResource $image): Collection
    {
        $digest = $this->storedImage($image)->build_digest->getOrElse('');

        return ToolkitBuild::query()->forSelection($digest)->get();
    }
}
