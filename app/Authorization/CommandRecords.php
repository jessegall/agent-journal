<?php

declare(strict_types=1);

namespace App\Authorization;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Reflection\Reflector;
use Illuminate\Database\Eloquent\Model;

/**
 * The records a command names, read from its targets and children, whatever its properties are called.
 */
final class CommandRecords
{
    /**
     * Whether the commands of the class name a record of the model as a target.
     *
     * @param  class-string<Command>  $command
     * @param  class-string<Model>  $model
     */
    public static function isNamedBy(string $command, string $model): bool
    {
        foreach (Reflector::of($command)->properties() as $property) {
            foreach ($property->findAttribute(Target::class) as $target) {
                if ($target->class === $model) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Whether the commands of the class say themselves what a user must be allowed on a record of the model.
     *
     * @param  class-string<Command>  $command
     * @param  class-string<Model>  $model
     */
    public static function haveOwnPolicyFor(string $command, string $model): bool
    {
        return array_any(
            [...Reflector::of($command)->attributes(Policy::class)],
            static fn (Policy $policy): bool => $policy->model === $model,
        );
    }

    /**
     * The ids of the records the command names, as a target or as a child, by their class.
     *
     * @param  Command  $command
     * @return array<class-string<Model>, list<string>>
     */
    public static function idsIn(Command $command): array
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
}
