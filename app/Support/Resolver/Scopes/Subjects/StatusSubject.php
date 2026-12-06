<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes\Subjects;

use App\Support\Eloquent\JournalBuilder;
use BackedEnum;

/**
 * A subject resolver whose records have one of a fixed set of statuses: it names their enum and keeps the records of one.
 */
interface StatusSubject
{
    /**
     * @return class-string<BackedEnum>
     */
    public static function statusType(): string;

    /**
     * @param  JournalBuilder<*>  $query
     */
    public static function restrictToStatus(JournalBuilder $query, BackedEnum $status): void;
}
