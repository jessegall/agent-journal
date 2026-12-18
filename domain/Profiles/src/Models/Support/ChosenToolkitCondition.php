<?php

declare(strict_types=1);

namespace Domain\Profiles\Models\Support;

use Illuminate\Database\Eloquent\Builder;

/**
 * Limits a profile's saved choices by the toolkits chosen in their manifest.
 */
final readonly class ChosenToolkitCondition
{
    /**
     * Keeps the choices with a chosen toolkit whose name holds the words.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $choices
     * @param  string  $words
     * @return void
     */
    public static function named(Builder $choices, string $words): void
    {
        $choices->whereRaw(
            <<<'SQL'
                exists (
                    select 1 from jsonb_array_elements(manifest->'entries') as entry
                    where manifest->'chosen' @> jsonb_build_array(entry->'reference') and entry->>'name' ilike ?
                )
                SQL,
            [
                "%{$words}%",
            ],
        );
    }
}
