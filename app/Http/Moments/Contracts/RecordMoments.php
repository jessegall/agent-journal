<?php

declare(strict_types=1);

namespace App\Http\Moments\Contracts;

use App\Engine\Domains\RootModel;
use App\Http\Moments\RecordMomentData;

/**
 * How a domain draws its records in the conversation they came up in.
 */
interface RecordMoments
{
    /**
     * The model of the records.
     *
     * @return class-string<RootModel>
     */
    public function model(): string;

    /**
     * What the conversation shows for each record, by its id; a record that is gone has nothing.
     *
     * @param  list<string>  $recordIds
     * @return array<string, RecordMomentData>
     */
    public function momentsOf(array $recordIds): array;
}
