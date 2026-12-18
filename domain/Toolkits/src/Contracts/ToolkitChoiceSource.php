<?php

declare(strict_types=1);

namespace Domain\Toolkits\Contracts;

use App\Engine\Options\Option;

/**
 * What another domain has chosen of the catalogue for its records: so a toolkit in use is not archived, its page shows
 * where it is, an agent starts on the image of its toolkits and an image in use is kept.
 */
interface ToolkitChoiceSource
{
    /**
     * How many of the domain's records use each of the entries, by key; an entry none uses counts 0.
     *
     * @param  list<string>  $keys
     * @return array<string, int>
     */
    public function countsOf(array $keys): array;

    /**
     * The names of the first records that use the entry, at most the limit.
     *
     * @param  string  $key
     * @param  int  $limit
     * @return list<string>
     */
    public function usersOf(string $key, int $limit): array;

    /**
     * Every record with an image of toolkits, by name.
     *
     * @return list<ToolkitHolder>
     */
    public function holders(): array;

    /**
     * The toolkits the actor's record has applied, each as key@version; none for an actor without toolkits.
     *
     * @param  string  $actorId
     * @return Option<list<string>>
     */
    public function pinsOfActor(string $actorId): Option;

    /**
     * The digests of the toolkits every record has applied now, the builds that are in use.
     *
     * @return list<string>
     */
    public function appliedDigests(): array;
}
