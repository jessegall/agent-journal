<?php

declare(strict_types=1);

namespace Domain\Questions\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use Domain\Questions\Dto\ShownRecord;

/**
 * Lets the records of one type be shown by a question.
 */
interface ShownRecordSource
{
    /**
     * The type of record, such as document.
     */
    public function type(): string;

    /**
     * The record the actor may read, to be shown; none when it is not there or that the actor may not read.
     *
     * @param  string  $id
     * @param  Actor  $actor
     * @return Option<ShownRecord>
     */
    public function shownTo(string $id, Actor $actor): Option;

    /**
     * The address of each of the records that is still there, by its id.
     *
     * @param  list<string>  $ids
     * @return array<string, Option<string>>  none as the address of a file the question sends itself
     */
    public function addressesOf(array $ids): array;
}
