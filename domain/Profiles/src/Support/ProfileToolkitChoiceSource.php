<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Engine\Options\Option;
use Domain\Profiles\Models\Profile;
use Domain\Toolkits\Contracts\ToolkitChoiceSource;
use Override;

/**
 * The images the profiles picked for their agents.
 */
final readonly class ProfileToolkitChoiceSource implements ToolkitChoiceSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function imageOfActor(string $actorId): Option
    {
        return Profile::query()
            ->offered()
            ->forAgent($actorId)
            ->option()
            ->flatMap(static fn (Profile $profile): Option => $profile->toolkit_image_id);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function usersOfImage(string $imageId): array
    {
        return Profile::query()->offered()->pickingImage($imageId)->orderedByName()->pluck('name')->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function driversOfImage(string $imageId): array
    {
        $drivers = [];

        foreach (Profile::query()->offered()->pickingImage($imageId)->get() as $profile) {
            $drivers[$profile->driver->key()] = $profile->driver->key();
        }

        return array_values($drivers);
    }
}
