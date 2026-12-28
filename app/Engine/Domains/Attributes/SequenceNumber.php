<?php

declare(strict_types=1);

namespace App\Engine\Domains\Attributes;

use App\Engine\Domains\ChildModel;
use App\Engine\Reflection\Reflector;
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
     * @param  bool  $isAutomatic  whether to assign a number each time a record is created
     */
    public function __construct(public string $column, public bool $isAutomatic = true) {}

    /**
     * Whether records of the model are called by their number: one of its sequences fills the number column.
     */
    public static function numbers(Model $record): bool
    {
        foreach (Reflector::of($record)->attributes(self::class) as $sequence) {
            if ($sequence->column === 'number') {
                return true;
            }
        }

        return false;
    }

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
     * The next number of the record: the highest of its root's records plus one for a child, and the next of the model's
     * own sequence for any other. A command that took the same number as another is done again.
     */
    private function sequenceNumberOf(Model $record): int
    {
        if ($record instanceof ChildModel) {
            $root = $record->root();

            $highest = $root->getChild()->newQuery()
                ->where($root->getForeignKeyName(), $root->getParentKey())
                ->max($this->column);

            return (int) $highest + 1;
        }

        $sequence = self::sequenceOf($record, $this->column);
        $next = $record->getConnection()->selectOne('select nextval(?) as number', [$sequence]);

        return (int) $next->number;
    }

    /**
     * The number the next record of the root model gets, read without giving it out.
     */
    public static function upcomingOf(Model $record): int
    {
        $sequence = $record->getConnection()->table(self::sequenceOf($record))->sole(['last_value', 'is_called']);

        if ($sequence->is_called) {
            return $sequence->last_value + 1;
        }

        return $sequence->last_value;
    }

    /**
     * The name of the sequence that numbers the records of the root model.
     */
    private static function sequenceOf(Model $record, string $column = 'number'): string
    {
        return "{$record->getTable()}_{$column}_seq";
    }
}
