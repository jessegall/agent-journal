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
     */
    public function __construct(public string $column) {}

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
     * The next number of the record: the highest of its root's records plus one for a child, whose root the command has
     * locked, and the next of the model's own sequence for any other.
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

        $sequence = $record->getTable().'_number_seq';
        $next = $record->getConnection()->selectOne('select nextval(?) as number', [$sequence]);

        return (int) $next->number;
    }
}
