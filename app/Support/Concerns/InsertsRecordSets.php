<?php

declare(strict_types=1);

namespace App\Support\Concerns;

/**
 * Writes a set of a model's new rows in one insert, for rows that raise no fact of their own: each row is built by
 * the model's own constructor first, so its id, casts and timestamps are the ones a save would write.
 */
trait InsertsRecordSets
{
    /**
     * Inserts the unsaved rows in one statement, and gives the ids it wrote, in the order of the rows.
     *
     * @param  list<static>  $records
     * @return list<string>
     */
    protected static function insertRecords(array $records): array
    {
        if ($records === []) {
            return [];
        }

        $attributes = [];
        $ids = [];

        foreach ($records as $record) {
            $record->setUniqueIds();

            if ($record->usesTimestamps()) {
                $record->updateTimestamps();
            }

            $attributes[] = $record->getAttributes();
            $ids[] = (string) $record->getKey();
        }

        static::query()->insert($attributes);

        return $ids;
    }
}
