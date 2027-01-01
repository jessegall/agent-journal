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
     * The names of the records that picked each of the images, in their order, by the id of the image; an empty list
     * for an image nobody picked.
     *
     * @param  list<string>  $imageIds
     * @return array<string, list<string>>
     */
    public function usersOfImages(array $imageIds): array;

    /**
     * The keys of the drivers the records that picked each of the images run on, by the id of the image; an empty list
     * for an image nobody picked.
     *
     * @param  list<string>  $imageIds
     * @return array<string, list<string>>
     */
    public function driversOfImages(array $imageIds): array;
}
