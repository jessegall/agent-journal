<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mentions\Matches\Concerns;

use App\Engine\Domains\ModelQuery;
use App\Engine\Records\RecordReference;
use Domain\Core\Inboxes\Mentions\Mention;
use Domain\Core\Inboxes\Mentions\WordGroup;

/**
 * Finds the records whose column holds exactly what the text says.
 */
trait FindsExactValues
{
    /**
     * The mention of each record whose column holds one of the values, wherever the text says it.
     *
     * @param  ModelQuery<covariant \App\Engine\Domains\RootModel>  $records
     * @param  string  $column
     * @param  array<array-key, list<WordGroup>>  $groups  the words of the text by the value they say
     * @return list<Mention>
     */
    private static function mentionsOf(ModelQuery $records, string $column, array $groups): array
    {
        if ($groups === []) {
            return [];
        }

        $mentions = [];

        foreach ($records->havingOneOf($column, array_keys($groups))->get() as $record) {
            foreach ($groups[$record->getAttribute($column)] as $group) {
                $mentions[] = Mention::certain(RecordReference::of($record), $group);
            }
        }

        return $mentions;
    }
}
