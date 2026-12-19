<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;

/**
 * The roots one command works on, locked in one order for every command: by their class, then by their id. Two commands
 * that name the same roots in another order never wait on each other.
 */
final readonly class LockedRootRegistry
{
    /**
     * @param  array<class-string<RootModel>, Collection<string, covariant RootModel>>  $roots
     */
    private function __construct(private array $roots) {}

    /**
     * Locks the roots with the ids, one query for each class; an id no root has is left out.
     *
     * @param  array<class-string<RootModel>, list<string>>  $idsByClass
     * @return self
     */
    public static function of(array $idsByClass): self
    {
        ksort($idsByClass);

        $roots = [];

        foreach ($idsByClass as $class => $ids) {
            $roots[$class] = $class::lockMany($ids);
        }

        return new self($roots);
    }

    /**
     * The locked root with the id; none when there is none.
     *
     * @param  class-string<RootModel>  $class
     * @param  string  $id
     * @return Option<RootModel>
     */
    public function find(string $class, string $id): Option
    {
        return Option::fromValue($this->roots[$class]->get($id));
    }

    /**
     * The locked root with the id; refused when there is none.
     *
     * @param  class-string<RootModel>  $class
     * @param  string  $id
     * @return RootModel
     */
    public function findOrFail(string $class, string $id): RootModel
    {
        return $this->find($class, $id)->getOrThrow(new ModelNotFoundException()->setModel($class, [$id]));
    }
}
