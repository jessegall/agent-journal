<?php

declare(strict_types=1);

namespace App\Authorization;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Engine\Domains\ChildModel;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Asks the policy of the records a command names whether an actor may run it.
 */
final readonly class CommandAuthorizer
{
    public function __construct(private Gate $gate) {}

    /**
     * Refuses the command unless the policy allows the actor every record of its model the command names.
     */
    public function authorize(Command $command, Policy $policy, Actor $actor): void
    {
        $gate = $this->gate->forUser($actor);
        $model = $policy->model;

        if ($policy->ability->is(Authorize::Create)) {
            $gate->authorize($policy->ability, $model);

            return;
        }

        $idsByModel = CommandRecords::idsIn($command);
        $ids = $idsByModel[$model] ?? [];

        if ($ids === []) {
            throw new ModelNotFoundException();
        }

        foreach (self::queryOf($model, $idsByModel)->findOrFail($ids) as $record) {
            $gate->authorize($policy->ability, $record);
        }
    }

    /**
     * Whether the actor may read every record the command names; false when it names none. A child is read with its root.
     */
    public function allowsReading(Command $command, Actor $actor): bool
    {
        $gate = $this->gate->forUser($actor);
        $roots = array_filter(CommandRecords::idsIn($command), self::isRoot(...), ARRAY_FILTER_USE_KEY);

        if ($roots === []) {
            return false;
        }

        return array_all($roots, self::readsAll($gate, ?, ?));
    }

    /**
     * Whether the records of the class stand on their own.
     *
     * @param  class-string<Model>  $model
     * @return bool
     */
    private static function isRoot(string $model): bool
    {
        return ! is_subclass_of($model, ChildModel::class);
    }

    /**
     * Whether each of the records is there and may be read.
     *
     * @param  Gate  $gate
     * @param  list<string>  $ids
     * @param  class-string<Model>  $model
     * @return bool
     */
    private static function readsAll(Gate $gate, array $ids, string $model): bool
    {
        $records = $model::query()->findMany($ids);

        if ($records->count() !== count($ids)) {
            return false;
        }

        return $records->every($gate->allows(Authorize::Read, ?));
    }

    /**
     * The records of the class the command may name: for a child, those of the roots it names.
     *
     * @param  class-string<Model>  $model
     * @param  array<class-string<Model>, list<string>>  $idsByModel
     * @return Builder<covariant Model>
     */
    private static function queryOf(string $model, array $idsByModel): Builder
    {
        if (! is_subclass_of($model, ChildModel::class)) {
            return $model::query();
        }

        $rootClass = $model::rootClass();
        $roots = $rootClass::query()->whereKey($idsByModel[$rootClass] ?? []);

        return $model::queryUnder($roots);
    }
}
