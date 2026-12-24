<?php

declare(strict_types=1);

namespace App\Authorization;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Domains\ChildModel;
use App\Engine\Reflection\Reflector;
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

        $idsByModel = self::recordIdsIn($command);
        $ids = $idsByModel[$model] ?? [];

        if ($ids === []) {
            throw new ModelNotFoundException();
        }

        foreach (self::queryOf($model, $idsByModel)->findOrFail($ids) as $record) {
            $gate->authorize($policy->ability, $record);
        }
    }

    /**
     * The ids of the records the command names, as a target or as a child, by their class.
     *
     * @param  Command  $command
     * @return array<class-string<Model>, list<string>>
     */
    private static function recordIdsIn(Command $command): array
    {
        $named = [];

        foreach (Reflector::of($command)->properties() as $property) {
            foreach ($property->findAttribute(Target::class) as $target) {
                $named[] = $target->rootIdsIn($command);
            }

            foreach ($property->findAttribute(Child::class) as $child) {
                $named[] = $child->childIdsIn($command);
            }
        }

        $ids = [];

        foreach ($named as $idsByModel) {
            foreach ($idsByModel as $model => $recordIds) {
                $ids[$model] = [...$ids[$model] ?? [], ...$recordIds];
            }
        }

        return $ids;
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
