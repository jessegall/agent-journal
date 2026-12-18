<?php

declare(strict_types=1);

namespace App\Engine\Domains\Attributes;

use App\Engine\Domains\ChildModel;
use App\Engine\Domains\NumberAllocator;
use Attribute;
use Illuminate\Database\Eloquent\Model;

/**
 * A column of a model that a new record gets its next number in when it was not given one: a root model's next of its
 * own sequence, a child model's highest among its root's records plus one.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final readonly class SequenceNumber
{
    /**
     * @param  string  $column  the column the number fills
     */
    public function __construct(public string $column) {}

    /**
     * Gives the new record its next number in the column, unless the column was given.
     */
    public function assignTo(Model $record): void
    {
        if ($record->isDirty($this->column)) {
            return;
        }

        $number = $this->sequenceNumberOf($record);

        $record->setAttribute($this->column, $number);
    }

    /**
     * The next number of the record: under its root for a child model, from the model's sequence for any other.
     */
    private function sequenceNumberOf(Model $record): int
    {
        if ($record instanceof ChildModel) {
            return NumberAllocator::nextUnder($record->root(), $this->column);
        }

        return NumberAllocator::of($record::class)->next();
    }
}
