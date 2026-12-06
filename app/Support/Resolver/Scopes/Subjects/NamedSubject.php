<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes\Subjects;

use App\Support\Eloquent\JournalBuilder;

/**
 * A subject resolver whose records have a name: it keeps those with exactly this name with the model's own
 * predicate.
 */
interface NamedSubject
{
    /**
     * @param  JournalBuilder<*>  $query
     */
    public static function restrictToName(JournalBuilder $query, string $name): void;
}
