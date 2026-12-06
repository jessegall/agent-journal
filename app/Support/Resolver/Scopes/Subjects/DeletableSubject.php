<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes\Subjects;

use App\Support\Eloquent\JournalBuilder;

/**
 * A subject resolver whose records can be deleted and kept: it keeps the deleted ones or the others.
 */
interface DeletableSubject
{
    /**
     * @param  JournalBuilder<*>  $query
     */
    public static function restrictToDeletion(JournalBuilder $query, bool $isDeleted): void;
}
