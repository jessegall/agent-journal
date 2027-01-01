<?php

declare(strict_types=1);

namespace Domain\Toolkits\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Contracts\ToolkitChoiceSource;
use Domain\Toolkits\Models\ToolkitImage;
use Override;

/**
 * The driver an image made for a program is built on: the one its agent runs on.
 */
final readonly class ProgramImageChoiceSource implements ToolkitChoiceSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function imageOfActor(string $actorId): Option
    {
        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function usersOfImages(array $imageIds): array
    {
        return array_fill_keys($imageIds, []);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function driversOfImages(array $imageIds): array
    {
        $drivers = array_fill_keys($imageIds, []);

        foreach (ToolkitImage::query()->whereKey($imageIds)->get(['id', 'program_driver']) as $image) {
            $drivers[$image->id] = [...$image->program_driver];
        }

        return $drivers;
    }
}
