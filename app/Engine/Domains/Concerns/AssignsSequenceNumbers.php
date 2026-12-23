<?php

declare(strict_types=1);

namespace App\Engine\Domains\Concerns;

use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Reflection\Reflector;
use Illuminate\Database\Eloquent\Model;

/**
 * Gives a new record the next number of each column its model marks with #[SequenceNumber] and the record was not given.
 */
trait AssignsSequenceNumbers
{
    /**
     * Registers the numbering of new records, for a model that marks a column with #[SequenceNumber].
     */
    protected static function bootAssignsSequenceNumbers(): void
    {
        if (Reflector::of(static::class)->hasAttribute(SequenceNumber::class)) {
            static::creating(self::assignSequenceNumbers(...));
        }
    }

    /**
     * Gives the new record the next number of each column its model marks.
     */
    private static function assignSequenceNumbers(Model $record): void
    {
        foreach (Reflector::of($record)->attributes(SequenceNumber::class) as $sequenceNumber) {
            if ($sequenceNumber->isAutomatic) {
                $sequenceNumber->assignTo($record);
            }
        }
    }
}
