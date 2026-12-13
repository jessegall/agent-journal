<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Gives a numbered model its next number from the model's own sequence, `<table>_number_seq`: journal-wide, never given
 * twice, gaps allowed after a rollback.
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
     * The next number among the records of one root, such as the revisions of a document. The command that creates the record
     * has locked the root, so no two get one number.
     *
     * @param  HasMany<covariant Model, covariant Model>  $records
     * @return int
     */
    public static function nextAmong(HasMany $records): int
    {
        return (int) $records->max('number') + 1;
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
