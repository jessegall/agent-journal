<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Agents\Contracts\HookInput;
use App\Bus\CommandFrame;
use App\Bus\Contracts\CommandTransaction;
use App\Bus\Contracts\PipelineDefinition;
use App\Bus\Contracts\Work\UnitOfWork;
use App\Projects\Contracts\Work\StackTransaction;
use App\Skills\Contracts\Work\StackTransactionRunner;
use App\States\AgentState;
use App\States\StackTransaction as StackTransactionOwner;
use App\Support\Reflection\Reflector;
use Illuminate\Contracts\Container\Container;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Support\CodeReferenceScan;
use Tests\Support\ScanCache\DomainFileReader;

/**
 * The classes whose work runs inside an event unit outside a handler: the bus steps in the command's transaction,
 * transaction listeners, states and hook inputs, classes that run work through a transaction owner, the pipes of their
 * pipelines, and the listeners of events sent only inside a unit.
 */
final readonly class UnitRootList
{
    /**
     * The namespace of the objects a profile script calls, which run only inside a profile run's unit.
     */
    private const string SCRIPT_OBJECTS = 'App\\Support\\Objects\\';

    /**
     * The transaction owners whose work closures run inside an event unit, and the command transaction a class
     * asserts it runs in.
     */
    private const array UNIT_OWNERS = [
        CommandTransaction::class,
        StackTransactionOwner::class,
        StackTransaction::class,
        StackTransactionRunner::class,
        UnitOfWork::class,
    ];

    /**
     * @param  list<string>  $folders
     * @param  class-string  $transactionListenerAttribute
     * @return list<string>
     */
    public static function in(array $folders, string $transactionListenerAttribute, Container $container): array
    {
        $roots = [];

        foreach (ArchitectureTester::findingsByFile(new CodeReferenceScan(), DomainFileReader::in($folders)) as $results) {
            $declared = self::valuesOf($results, CodeReferenceScan::DECLARES);
            $named = self::valuesOf($results, CodeReferenceScan::NAMES);
            $ownsUnit = array_intersect($named, self::UNIT_OWNERS) !== [];

            foreach ($declared as $class) {
                if ($ownsUnit || self::runsInUnit($class, $transactionListenerAttribute)) {
                    $roots[] = $class;
                }
            }

            if ($ownsUnit) {
                array_push($roots, ...self::pipesNamedBy($named, $container));
            }
        }

        return array_values(array_unique([...$roots, ...CommandFrame::INSIDE]));
    }

    /**
     * The listeners of every request event whose senders all run inside a unit: a request event is answered at once
     * where it is sent, so its listeners run in the sender's unit.
     *
     * @param  list<string>  $folders
     * @param  array<string, list<string>>  $reachedFiles  the files a unit holds, relative to the project root
     * @return list<string>
     */
    public static function requestListenersIn(array $folders, array $reachedFiles, string $projectRoot): array
    {
        $heldRequests = [];

        foreach (EventOwnerScan::expected($projectRoot) as $event => $expectation) {
            $builders = $expectation['builders'];

            if ($expectation['role'] === EventRole::Request && $builders !== []
                && array_diff($builders, array_keys($reachedFiles)) === []) {
                $heldRequests[] = $event;
            }
        }

        $listeners = [];

        foreach (ArchitectureTester::findingsByFile(new CodeReferenceScan(), DomainFileReader::in($folders)) as $results) {
            if (array_intersect(self::valuesOf($results, CodeReferenceScan::SERVES), $heldRequests) !== []) {
                array_push($listeners, ...self::valuesOf($results, CodeReferenceScan::DECLARES));
            }
        }

        return array_values(array_unique($listeners));
    }

    /**
     * @param  list<string>  $results
     * @return list<string>
     */
    private static function valuesOf(array $results, string $prefix): array
    {
        return array_values(array_map(
            fn (string $result) => substr($result, strlen($prefix)),
            array_filter($results, fn (string $result) => str_starts_with($result, $prefix)),
        ));
    }

    /**
     * Whether the class only ever runs inside a unit: a transaction listener, a script object, or a state or hook
     * input, which run only in a hook walk or a fact delivery, both inside the stack transaction.
     *
     * @param  class-string  $transactionListenerAttribute
     */
    private static function runsInUnit(string $class, string $transactionListenerAttribute): bool
    {
        if (! Reflector::exists($class)) {
            return false;
        }

        $declaration = Reflector::of($class);

        return $declaration->hasAttribute($transactionListenerAttribute)
            || str_starts_with($class, self::SCRIPT_OBJECTS)
            || $declaration->isSubclassOf(AgentState::class)
            || $declaration->implements(HookInput::class);
    }

    /**
     * The pipe classes of every pipeline among the named classes.
     *
     * @param  list<string>  $named
     * @return list<string>
     */
    private static function pipesNamedBy(array $named, Container $container): array
    {
        $pipes = [];

        foreach ($named as $class) {
            if (! Reflector::exists($class) || ! Reflector::of($class)->implements(PipelineDefinition::class)) {
                continue;
            }

            $definition = $container->make($class);

            if ($definition instanceof PipelineDefinition) {
                array_push($pipes, ...array_filter($definition->pipes(), is_string(...)));
            }
        }

        return $pipes;
    }
}
