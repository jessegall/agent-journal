<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes\Subjects;

use App\Support\Eloquent\JournalBuilder;
use BackedEnum;

/**
 * A subject resolver whose records have one of a fixed set of types: it names their enum and keeps the records of one.
 */
interface TypedSubject
{
    /**
     * @return class-string<BackedEnum>
     */
    public static function recordType(): string;

    /**
     * @param  JournalBuilder<*>  $query
     */
    public static function restrictToType(JournalBuilder $query, BackedEnum $type): void;
}
