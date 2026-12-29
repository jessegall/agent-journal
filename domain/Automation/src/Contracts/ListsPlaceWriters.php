<?php

declare(strict_types=1);

namespace Domain\Automation\Contracts;

/**
 * Selects the writers of a place among a known group of actors.
 */
interface ListsPlaceWriters extends PlaceAccess
{
    /**
     * The actors in the group who may write in the record.
     *
     * @param  string  $recordId
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    public function writersAmong(string $recordId, array $actorIds): array;
}
