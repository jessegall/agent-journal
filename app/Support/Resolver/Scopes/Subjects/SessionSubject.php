<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes\Subjects;

use App\Support\Eloquent\JournalBuilder;

/**
 * A subject resolver whose records belong to an agent session: it keeps those of one session with the model's own
 * predicate.
 */
interface SessionSubject
{
    /**
     * @param  JournalBuilder<*>  $query
     */
    public static function restrictToSession(JournalBuilder $query, string $sessionId): void;
}
