<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Options\Option;
use App\Engine\Overview\Contracts\OverviewSection;
use App\Engine\Sessions\Models\DriverRun;
use Override;

/**
 * The commands of the image an agent works on, in its overview; left out for an agent without them.
 */
final readonly class ImageCommandsSection implements OverviewSection
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function heading(): string
    {
        return __('core.overview.image_commands');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function priority(): int
    {
        return 550;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function linesFor(Actor $actor): array
    {
        $image = DriverRun::query()->openOfActor($actor->actorId())->latest()->latest('id')->option()
            ->flatMap(static fn (DriverRun $run): Option => $run->driver_image);

        return $image->map(static fn (DriverImageData $given): array => $given->commands)
            ->filter(static fn (array $names): bool => $names !== [])
            ->map(static fn (array $names): array => [self::lineOf($names)])
            ->getOrElse([]);
    }

    /**
     * The line that names the commands, sorted.
     *
     * @param  list<string>  $names
     * @return string
     */
    private static function lineOf(array $names): string
    {
        sort($names);

        return __('core.overview.image_commands_names', ['names' => implode(', ', $names)]);
    }
}
