<?php

declare(strict_types=1);

namespace Domain\Toolkits\Contracts;

use App\Engine\Options\Option;

/**
 * Which image another domain's records picked: so an agent starts on the image its record picked, an image's page shows
 * who uses it, and its Build runs on the drivers they run on.
 */
interface ToolkitChoiceSource
{
    /**
     * The id of the image the actor's record picked; none for an actor whose record picked no image.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    public function imageOfActor(string $actorId): Option;

    /**
     * The names of the records that picked the image, by name.
     *
     * @param  string  $imageId
     * @return list<string>
     */
    public function usersOfImage(string $imageId): array;

    /**
     * The keys of the drivers the records that picked the image run on.
     *
     * @param  string  $imageId
     * @return list<string>
     */
    public function driversOfImage(string $imageId): array;
}
