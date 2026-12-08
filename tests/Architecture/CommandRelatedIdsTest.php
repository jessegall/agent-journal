<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Models\Support\Contracts\RootModel;
use App\Projects\ProjectTarget;
use App\Support\Reflection\ReflectedMethod;
use App\Support\Reflection\Reflector;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Tests\Architecture\Support\CommandIdScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A command never carries the ids of two root models where one belongs to the other: its handler reads the one
 * through the other, so the two can never disagree (owner 62816). A child's id beside its root's stays, and so does
 * the project a project target names for its access check.
 */
#[TimeLimit(seconds: 30, reason: 'It parses every PHP file of app and the domains.')]
final class CommandRelatedIdsTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/CommandRelatedIds';

    private const string ADVICE = 'Drop the id the handler can read through the other record, and read it there.';

    public function test_a_command_carrying_the_ids_of_two_related_models_is_found(): void
    {
        $found = self::faultsIn([base_path(self::FIXTURES)], [app_path(), ...DomainFileReader::domainCode()]);

        $this->assertSame(['SessionOfAgentCommand: agentId and sessionId'], array_map(self::shortOf(...), $found));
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
        $models = self::modelsByName($modelFolders);
        $faults = [];

        foreach (ScanCache::findingsInFolders(new CommandIdScan(), $commandFolders) as $facts) {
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
     * @param  array<string, string>  $models
     * @return list<string>
     */
    private static function faultsOf(string $command, array $ids, array $models): array
    {
        $faults = [];

        $ids = array_values(array_filter($ids, static fn (string $id) => ! self::isProjectOfTarget($command, $id)));

        foreach ($ids as $index => $first) {
            foreach (array_slice($ids, $index + 1) as $second) {
                $firstModel = self::modelOf($first, $models);
                $secondModel = self::modelOf($second, $models);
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
     * The model an id property names, such as Inbox for inboxIds and AgentSession for sessionId; empty when no model,
     * or more than one, has that name.
     *
     * @param  array<string, string>  $models
     */
    private static function modelOf(string $id, array $models): string
    {
        $subject = Str::studly(Str::singular(Str::beforeLast($id, 'Id')));
        $matching = array_filter($models, static fn (string $model, string $short) => str_ends_with($short, $subject), ARRAY_FILTER_USE_BOTH);
        $exact = $models[$subject] ?? '';

        return $exact !== '' ? $exact : (count($matching) === 1 ? array_values($matching)[0] : '');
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

    /**
     * Each model by its short name.
     *
     * @param  list<string>  $folders
     * @return array<string, string>
     */
    private static function modelsByName(array $folders): array
    {
        $models = [];

        foreach (ScanCache::findingsInFolders(new CommandIdScan(), $folders) as $facts) {
            foreach ($facts as $fact) {
                if ($fact['fact'] === 'model') {
                    $models[class_basename($fact['class'])] = $fact['class'];
                }
            }
        }

        return $models;
    }

    private static function shortOf(string $fault): string
    {
        return class_basename(Str::before($fault, ':')).':'.Str::after($fault, ':');
    }
}
