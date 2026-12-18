<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Gives a numbered model its next number: from the model's own sequence, `<table>_number_seq`, journal-wide, never
 * given twice, gaps allowed after a rollback; or the highest among the records under one parent, plus one.
 */
final readonly class NumberAllocator
{
    private function __construct(private Model $model) {}

    /**
     * The allocator of a numbered model's sequence.
     *
     * @param  class-string<Model>  $model
     * @return self
     */
    public static function of(string $model): self
    {
        return new self(new $model());
    }

    /**
     * The highest value of the column among the records under the record's parent, plus one. The command that creates
     * the record has locked the parent, so no two get one number.
     *
     * @param  BelongsTo<covariant Model, covariant Model>  $parent
     * @param  string  $column
     * @return int
     */
    public static function nextUnder(BelongsTo $parent, string $column): int
    {
        $foreignKey = $parent->getForeignKeyName();
        $parentId = $parent->getParentKey();
        $highest = $parent->getChild()->newQuery()->where($foreignKey, $parentId)->max($column);

        return (int) $highest + 1;
    }

    /**
     * The next number of the model's sequence.
     */
    public function next(): int
    {
        $sequence = $this->model->getTable().'_number_seq';
        $next = $this->model->getConnection()->selectOne('select nextval(?) as number', [$sequence]);

        return (int) $next->number;
    }
}
