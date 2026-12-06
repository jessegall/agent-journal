<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes\Subjects;

use App\Support\Eloquent\JournalBuilder;

/**
 * A subject resolver whose records carry a version: it keeps those of one version with the model's own predicate.
 */
interface VersionedSubject
{
    /**
     * @param  JournalBuilder<*>  $query
     */
    public static function restrictToVersion(JournalBuilder $query, int $version): void;
}
