<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use App\Models\Support\Contracts\RootModel;
use App\Projects\ProjectTarget;
use App\Support\Reflection\ReflectedMethod;
use App\Support\Reflection\Reflector;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\CommandIdScan;
use Tests\Architecture\Support\ModelIndex;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A command never carries the ids of two related root models, and never a child's id without its root's; a handler
 * reads one record through the other. The project a project target names for its access check stays.
 */
#[TimeLimit(seconds: 30, reason: 'It parses every PHP file of app and the domains.')]
final class CommandRelatedIdsTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/CommandRelatedIds';

    private const string ADVICE = 'Drop an id the handler can read through another record, and give a child\'s id with its root\'s.';

    public function test_a_command_carrying_the_ids_of_two_related_models_is_found(): void
    {
        $found = self::faultsIn([base_path(self::FIXTURES)], [app_path(), ...DomainFileReader::domainCode()]);

        $expected = ['MessageAloneCommand: messageId without its root', 'SessionOfAgentCommand: agentId and sessionId'];

        $this->assertSame($expected, array_map(self::shortOf(...), $found));
    }

    public function test_no_command_carries_the_ids_of_two_related_models(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];

        $this->assertNoResults(self::faultsIn($folders, $folders), self::ADVICE);
    }

    /**
     * @param  list<string>  $commandFolders
     * @param  list<string>  $modelFolders
     * @return list<string>
     */
    private static function faultsIn(array $commandFolders, array $modelFolders): array
    {
        $models = ModelIndex::in($modelFolders);
        $faults = [];

        foreach (ArchitectureTester::findingsInFolders(CommandIdScan::class, $commandFolders) as $facts) {
            foreach ($facts as $fact) {
                if ($fact['fact'] === 'command') {
                    array_push($faults, ...self::faultsOf($fact['class'], $fact['ids'], $models));
                }
            }
        }

        return $faults;
    }

    /**
     * @param  list<string>  $ids
     * @return list<string>
     */
    private static function faultsOf(string $command, array $ids, ModelIndex $models): array
    {
        $faults = [];

        $ids = array_values(array_filter($ids, static fn (string $id) => ! self::isProjectOfTarget($command, $id)));

        foreach ($ids as $id) {
            if (self::isChildWithoutRoot($id, $ids, $models)) {
                $faults[] = "{$command}: {$id} without its root";
            }
        }

        foreach ($ids as $index => $first) {
            foreach (array_slice($ids, $index + 1) as $second) {
                $firstModel = $models->modelOf($first);
                $secondModel = $models->modelOf($second);
                $isRelated = self::areRoots($firstModel, $secondModel)
                    && (self::belongsTo($firstModel, $secondModel) || self::belongsTo($secondModel, $firstModel));

                if ($isRelated) {
                    $faults[] = "{$command}: {$first} and {$second}";
                }
            }
        }

        return $faults;
    }

    /**
     * Whether the id names a model that is no root while no other id of the command names a root it belongs to.
     *
     * @param  list<string>  $ids
     */
    private static function isChildWithoutRoot(string $id, array $ids, ModelIndex $models): bool
    {
        if (! $models->namesChild($id)) {
            return false;
        }

        $model = $models->modelOf($id);

        foreach ($ids as $other) {
            $root = $models->modelOf($other);

            $isRoot = $root !== '' && Reflector::matchesType($root, RootModel::class);

            if ($isRoot && self::belongsTo($model, $root)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether the id names the project a project target is checked in.
     */
    private static function isProjectOfTarget(string $command, string $id): bool
    {
        return $id === 'projectId' && Reflector::matchesType($command, ProjectTarget::class);
    }

    /**
     * Whether both are root models, and not the same one.
     */
    private static function areRoots(string $first, string $second): bool
    {
        return $first !== '' && $second !== '' && $first !== $second
            && Reflector::matchesType($first, RootModel::class) && Reflector::matchesType($second, RootModel::class);
    }

    /**
     * Whether the model has a belongs-to relation that gives the other model.
     */
    private static function belongsTo(string $model, string $other): bool
    {
        $record = new $model();

        foreach (Reflector::of($model)->methods() as $method) {
            if (self::isRelation($method) && $method->invokeOn($record)->getRelated()::class === $other) {
                return true;
            }
        }

        return false;
    }

    private static function isRelation(ReflectedMethod $method): bool
    {
        $type = $method->returnType();

        return $method->isPublicInstance()
            && $method->requiredParameterCount() === 0
            && $type->isDefined()
            && $type->get()->isNamed()
            && Reflector::matchesType($type->get()->name(), BelongsTo::class);
    }

    private static function shortOf(string $fault): string
    {
        return class_basename(Str::before($fault, ':')).':'.Str::after($fault, ':');
    }
}
