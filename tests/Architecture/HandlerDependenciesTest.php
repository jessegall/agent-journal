<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Access\Contracts\Policy;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Support\Files\FileService;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Contracts\Resolver;
use App\Support\Resolver\ModelResolver;
use Closure;
use Illuminate\Contracts\Bus\Dispatcher as BusDispatcher;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Events\Dispatcher as EventDispatcher;
use Illuminate\Contracts\Queue\Queue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue as QueueFacade;
use ReflectionClass;
use ReflectionFunction;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionUnionType;
use Spatie\LaravelData\Data;
use Tests\Architecture\Support\CallGraphScan;
use Tests\Architecture\Support\MethodEffectScan;
use Tests\Architecture\Support\ModelQueryOwnershipScan;
use Tests\Architecture\Support\QueryStartCheck;
use Tests\Fixtures\HandlerDependencies\DatabaseReminderStore;
use Tests\Fixtures\HandlerDependencies\FireReminderHandler;
use Tests\Fixtures\HandlerDependencies\ReminderArchiver;
use Tests\Fixtures\HandlerDependencies\ReminderCounter;
use Tests\Fixtures\HandlerDependencies\ReminderFinder;
use Tests\Fixtures\HandlerDependencies\ReminderHistory;
use Tests\Fixtures\HandlerDependencies\ReminderLabeler;
use Tests\Fixtures\HandlerDependencies\ReminderNotifier;
use Tests\Fixtures\HandlerDependencies\ReminderQuery;
use Tests\Fixtures\HandlerDependencies\ReminderStore;
use Tests\Fixtures\HandlerDependencies\ReminderSummary;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;
use Throwable;
use UnitEnum;

/**
 * A class a command handler uses is idempotent: through every method the handler calls, at any depth, it reads no
 * records, changes none, dispatches no event, job or command, and keeps no state; it may act on the outside (owner
 * 65008, 65023, 65066; .ai/guidelines/handler-dependencies.md; report 924). It fails on every handler and class.
 */
#[TimeLimit(seconds: 90, reason: 'It builds the call graph of every PHP file of the app and the domains.')]
final class HandlerDependenciesTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/HandlerDependencies';

    /**
     * The types a handler may use whatever they do: records and their resolvers, commands, policies, value classes,
     * enums, refusals and other handlers.
     */
    private const array UNJUDGED = [
        Model::class,
        Builder::class,
        Relation::class,
        Resolver::class,
        Command::class,
        Policy::class,
        Data::class,
        UnitEnum::class,
        Throwable::class,
        CommandHandler::class,
    ];

    /**
     * The namespaces of the journal's code and of this test's fixture; a framework class is not judged.
     */
    private const array JOURNAL_NAMESPACES = ['App\\', 'Domain\\', 'Tests\\Fixtures\\HandlerDependencies\\'];

    /**
     * The classes that are the outside themselves: what they keep mirrors the files they act on.
     */
    private const array OUTSIDE = [FileService::class];

    /**
     * The calls that fetch rows from a model, a query or a relation.
     */
    private const array MODEL_READS = ['fresh', 'refresh', 'load', 'loadMissing', 'loadCount', 'query', 'all'];

    /**
     * Eloquent's own calls that write rows, on a model, a query or a relation.
     */
    private const array ELOQUENT_WRITES = [
        'save', 'saveQuietly', 'saveOrFail', 'push', 'delete', 'deleteQuietly', 'forceDelete', 'update', 'increment',
        'decrement', 'touch', 'insert', 'insertOrIgnore', 'insertGetId', 'upsert', 'create', 'forceCreate',
        'firstOrCreate', 'updateOrCreate', 'restore', 'attach', 'detach', 'sync',
    ];

    /**
     * The types whose calls hand an event, a job or a command to someone else.
     */
    private const array DISPATCHERS = [
        BusDispatcher::class, EventDispatcher::class, Queue::class, Bus::class, Event::class, QueueFacade::class,
        JournalCommandDispatcher::class,
    ];

    /**
     * The types whose calls keep state between calls.
     */
    private const array STATE_KEEPERS = [Cache::class, CacheRepository::class, CacheFactory::class];

    public function test_each_type_of_dependency_is_found_and_a_validator_a_calculator_and_the_outside_are_not(): void
    {
        $this->app->bind(ReminderStore::class, DatabaseReminderStore::class);
        $handler = FireReminderHandler::class;

        $places = array_map(self::withoutPlace(...), self::findingsIn([base_path(self::FIXTURES)]));
        $found = array_values(array_unique($places));

        $this->assertSame([
            "{$handler} uses ".DatabaseReminderStore::class.': reads records',
            "{$handler} uses ".ReminderArchiver::class.': changes records',
            "{$handler} uses ".ReminderArchiver::class.': takes a model',
            "{$handler} uses ".ReminderCounter::class.': keeps state',
            "{$handler} uses ".ReminderFinder::class.': reads records',
            "{$handler} uses ".ReminderHistory::class.': reads records',
            "{$handler} uses ".ReminderHistory::class.': takes a model',
            "{$handler} uses ".ReminderLabeler::class.': takes a model',
            "{$handler} uses ".ReminderNotifier::class.': dispatches',
            "{$handler} uses ".ReminderNotifier::class.': takes a model',
            "{$handler} uses ".ReminderQuery::class.': reads records',
            "{$handler} uses ".ReminderSummary::class.': reads records',
            "{$handler} uses ".ReminderSummary::class.': takes a model',
        ], $found);
    }

    public function test_no_class_a_handler_uses_reads_writes_dispatches_or_keeps_state(): void
    {
        $this->assertNoResults(self::findingsIn([app_path(), ...DomainFileReader::domainCode()]));
    }

    /**
     * Each finding: the handler, the class it uses, what that class does and where.
     *
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function findingsIn(array $folders): array
    {
        $graph = ScanCache::findingsInFolders(new CallGraphScan(), $folders);
        $edges = self::edgesIn($graph);
        $effects = self::effectsReachable($edges, self::ownEffectsIn($folders, $graph));
        $findings = [];

        foreach (self::entriesIn($graph) as $entry) {
            array_push($findings, ...self::findingsOf($entry, $edges, $effects));
        }

        $unique = array_values(array_unique($findings));
        sort($unique);

        return $unique;
    }

    /**
     * @param  array<string, list<array{kind: string, from: string, to: string, line: int}>>  $graph
     * @return array<string, list<array{to: string, line: int}>>
     */
    private static function edgesIn(array $graph): array
    {
        $edges = [];

        foreach ($graph as $facts) {
            foreach ($facts as $fact) {
                if ($fact['kind'] === 'edge' && ! str_starts_with($fact['to'], '?::')) {
                    $edges[$fact['from']][] = ['to' => self::boundOf($fact['to']), 'line' => $fact['line']];
                }
            }
        }

        return $edges;
    }

    /**
     * @param  array<string, list<array{kind: string, from: string, to: string, line: int}>>  $graph
     * @return list<string>
     */
    private static function entriesIn(array $graph): array
    {
        $entries = [];

        foreach ($graph as $facts) {
            foreach ($facts as $fact) {
                if ($fact['kind'] === 'entry') {
                    $entries[] = $fact['from'];
                }
            }
        }

        return $entries;
    }

    /**
     * What each method does itself: its own effects, the reads its query starts make, and the sinks it calls.
     *
     * @param  list<string>  $folders
     * @param  array<string, list<array{kind: string, from: string, to: string, line: int}>>  $graph
     * @return array<string, array<string, string>> method => kind => where
     */
    private static function ownEffectsIn(array $folders, array $graph): array
    {
        $own = [];
        $changes = self::changesIn($graph);
        $modelTraits = self::modelTraitsIn($graph);
        $injected = self::injectedTypesIn($graph);

        foreach (ScanCache::findingsInFolders(new MethodEffectScan(), $folders) as $effects) {
            foreach ($effects as $effect) {
                if (self::countsAsEffect($effect['kind'], $effect['from'], $modelTraits, $injected)) {
                    $own[$effect['from']][self::phraseOf($effect['kind'])] ??= "{$effect['what']} in {$effect['from']}:{$effect['line']}";
                }
            }
        }

        foreach (ScanCache::findingsInFolders(new ModelQueryOwnershipScan(), $folders) as $starts) {
            foreach ($starts as $start) {
                $signature = QueryStartCheck::signatureOf($start);

                if ($signature !== null && $start['kind'] !== 'declares') {
                    $own[$start['location']]['reads records'] ??= "{$signature}:{$start['line']}";
                }
            }
        }

        foreach ($graph as $facts) {
            foreach (array_filter($facts, self::isEdge(...)) as $fact) {
                $sink = self::sinkOf($fact['to'], $changes);

                if ($sink !== null) {
                    $own[$fact['from']][$sink] ??= "{$fact['to']} in {$fact['from']}:{$fact['line']}";
                }
            }
        }

        return $own;
    }

    /**
     * @param  array{kind: string, from: string, to: string, line: int}  $fact
     */
    private static function isEdge(array $fact): bool
    {
        return $fact['kind'] === 'edge';
    }

    /**
     * @param  array<string, list<array{kind: string, from: string, to: string, line: int}>>  $graph
     * @return array<string, true>
     */
    private static function changesIn(array $graph): array
    {
        $changes = [];

        foreach ($graph as $facts) {
            foreach ($facts as $fact) {
                if ($fact['kind'] === 'change') {
                    $changes[$fact['from']] = true;
                }
            }
        }

        return $changes;
    }

    /**
     * Whether the effect counts. A write of state counts only in an object that outlives the call: a class the
     * container injects, never a record, a value, a refusal, a trait of the models or an object made for one call.
     *
     * @param  array<string, true>  $modelTraits
     * @param  array<string, true>  $injected
     */
    private static function countsAsEffect(string $effect, string $method, array $modelTraits, array $injected): bool
    {
        $class = explode('::', $method)[0];
        $isKeptObject = isset($injected[$class]) && ! isset($modelTraits[$class]) && ! self::isUnjudged($class);

        return $effect !== 'state' || $isKeptObject;
    }

    /**
     * The class a parameter is typed with; an empty name for a plain value.
     */
    private static function classTypeOf(ReflectionParameter $parameter): string
    {
        $type = $parameter->getType();
        $isClass = $type instanceof ReflectionNamedType && ! $type->isBuiltin();

        return $isClass ? $type->getName() : '';
    }

    /**
     * The objects that live longer than one call: what the container builds for a handler, followed from each
     * handler's constructor through the constructors of what it takes, with the class bound to each interface.
     *
     * @param  array<string, list<array{kind: string, from: string, to: string, line: int}>>  $graph
     * @return array<string, true>
     */
    private static function injectedTypesIn(array $graph): array
    {
        $injected = [];
        $waiting = array_map(static fn (string $entry) => explode('::', $entry)[0], self::entriesIn($graph));

        while ($waiting !== []) {
            $types = self::constructorTypesOf(array_pop($waiting));
            $unseen = array_values(array_diff($types, array_keys($injected)));

            foreach ($unseen as $type) {
                $injected[$type] = true;
                $waiting[] = $type;
            }
        }

        return $injected;
    }

    /**
     * The classes a class's constructor takes, an interface as the class the container binds to it.
     *
     * @return list<string>
     */
    private static function constructorTypesOf(string $class): array
    {
        if (! class_exists($class)) {
            return [];
        }

        $constructor = new ReflectionClass($class)->getConstructor();
        $types = [];

        $parameters = $constructor === null ? [] : $constructor->getParameters();
        $classTypes = array_filter(array_map(self::classTypeOf(...), $parameters));

        foreach ($classTypes as $name) {
            $bound = interface_exists($name) ? self::concreteOf($name) : $name;

            if ($bound !== null && class_exists($bound)) {
                $types[] = $bound;
            }
        }

        return $types;
    }

    /**
     * Every trait a model of the graph uses, at any depth.
     *
     * @param  array<string, list<array{kind: string, from: string, to: string, line: int}>>  $graph
     * @return array<string, true>
     */
    private static function modelTraitsIn(array $graph): array
    {
        $traits = [];

        foreach ($graph as $facts) {
            $class = explode('::', $facts[0]['from'] ?? '')[0];
            $isModel = class_exists($class) && Reflector::extendsType($class, Model::class);

            foreach ($isModel ? array_keys(self::handlerCodeOf($class)) : [] as $trait) {
                $traits[$trait] = true;
            }
        }

        return $traits;
    }

    private static function phraseOf(string $effect): string
    {
        return match ($effect) {
            'read' => 'reads records',
            'state' => 'keeps state',
            default => 'dispatches',
        };
    }

    /**
     * What a call does by itself: reads, changes, dispatches or keeps state; none for an ordinary call.
     *
     * @param  array<string, true>  $changes
     */
    private static function sinkOf(string $target, array $changes): string|null
    {
        [$class, $method] = explode('::', $target, 2);

        return match (true) {
            isset($changes[$target]) => 'changes records',
            ! Reflector::exists($class) => null,
            self::isRecordCode($class) && in_array($method, self::ELOQUENT_WRITES, true) => 'changes records',
            self::isRecordRead($class, $method) => 'reads records',
            self::matchesAny($class, self::DISPATCHERS), self::isDispatchableJob($class, $method) => 'dispatches',
            self::matchesAny($class, self::STATE_KEEPERS) => 'keeps state',
            default => null,
        };
    }

    private static function isRecordRead(string $class, string $method): bool
    {
        $isResolverTrait = trait_exists($class) && str_contains($class, '\\Resolvers\\');
        $isResolver = $isResolverTrait || self::matchesAny($class, [ModelResolver::class, AbstractResolver::class]);
        $reads = [...MethodEffectScan::READ_TERMINALS, ...self::MODEL_READS];

        return $isResolver || $class === DB::class || (self::isRecordCode($class) && in_array($method, $reads, true));
    }

    private static function isRecordCode(string $class): bool
    {
        return self::matchesAny($class, [Model::class, Builder::class, Relation::class, QueryBuilder::class]);
    }

    private static function isDispatchableJob(string $class, string $method): bool
    {
        return in_array($method, ['dispatch', 'dispatchSync', 'dispatchIf'], true) && method_exists($class, 'dispatch');
    }

    /**
     * @param  list<string>  $types
     */
    private static function matchesAny(string $class, array $types): bool
    {
        return array_any($types, static fn (string $type) => Reflector::matchesType($class, $type));
    }

    /**
     * What each method does through everything it calls, worked out backwards along the calls until nothing changes.
     * A call into the outside carries nothing back.
     *
     * @param  array<string, list<array{to: string, line: int}>>  $edges
     * @param  array<string, array<string, string>>  $own
     * @return array<string, array<string, string>>
     */
    private static function effectsReachable(array $edges, array $own): array
    {
        $callers = self::callersOf($edges);
        $effects = $own;
        $waiting = array_keys($own);

        while ($waiting !== []) {
            $method = array_pop($waiting);

            foreach (self::listedAt($callers, $method) as $caller) {
                $before = count($effects[$caller] ?? []);
                $effects[$caller] = ($effects[$caller] ?? []) + $effects[$method];

                if (count($effects[$caller]) > $before) {
                    $waiting[] = $caller;
                }
            }
        }

        return $effects;
    }

    /**
     * @param  array<string, list<array{to: string, line: int}>>  $edges
     * @return array<string, list<string>>
     */
    private static function callersOf(array $edges): array
    {
        $callers = [];

        foreach ($edges as $from => $calls) {
            foreach ($calls as $call) {
                if (! self::isOutside($call['to'])) {
                    $callers[$call['to']][] = $from;
                }
            }
        }

        return $callers;
    }

    private static function isOutside(string $method): bool
    {
        return in_array(explode('::', $method)[0], self::OUTSIDE, true);
    }

    /**
     * The findings of one handler: each class its own code calls into, with what that class does.
     *
     * @param  array<string, list<array{to: string, line: int}>>  $edges
     * @param  array<string, array<string, string>>  $effects
     * @return list<string>
     */
    private static function findingsOf(string $entry, array $edges, array $effects): array
    {
        $handler = explode('::', $entry)[0];
        $ownCode = self::handlerCodeOf($handler);
        $findings = [];

        foreach (self::handlerMethodsFrom($entry, $edges, $ownCode) as $method) {
            foreach (self::listedAt($edges, $method) as $call) {
                $class = explode('::', $call['to'])[0];
                $isDependency = ! isset($ownCode[$class]) && ! self::isUnjudged($class) && ! self::isOutside($call['to']);

                if (! $isDependency) {
                    continue;
                }

                foreach (self::listedAt($effects, $call['to']) as $phrase => $where) {
                    $findings[] = "{$handler} uses {$class}: {$phrase} ({$where})";
                }

                foreach (self::modelParametersOf($call['to']) as $parameter) {
                    $findings[] = "{$handler} uses {$class}: takes a model ({$call['to']} \${$parameter})";
                }
            }
        }

        return $findings;
    }

    /**
     * The parameters of the method that take a model: a class a handler uses is handed the model's resource instead.
     *
     * @return list<string>
     */
    private static function modelParametersOf(string $target): array
    {
        [$class, $method] = explode('::', $target, 2);

        if (! method_exists($class, $method)) {
            return [];
        }

        $names = [];

        foreach (new ReflectionMethod($class, $method)->getParameters() as $parameter) {
            $type = $parameter->getType();
            $types = $type instanceof ReflectionUnionType ? $type->getTypes() : [$type];

            if (array_any($types, self::isModelType(...))) {
                $names[] = $parameter->getName();
            }
        }

        return $names;
    }

    private static function isModelType(mixed $type): bool
    {
        return $type instanceof ReflectionNamedType && ! $type->isBuiltin()
            && Reflector::extendsType($type->getName(), Model::class);
    }

    /**
     * What a map holds for the method: its calls, its callers or its effects; nothing for a method the map does not
     * name, which calls nothing, is called by nothing or does nothing.
     *
     * @template T
     *
     * @param  array<string, array<array-key, T>>  $map
     * @return array<array-key, T>
     */
    private static function listedAt(array $map, string $method): array
    {
        return array_key_exists($method, $map) ? $map[$method] : [];
    }

    /**
     * The handler's own methods its entry reaches, through its class, its parents and its traits.
     *
     * @param  array<string, list<array{to: string, line: int}>>  $edges
     * @param  array<string, true>  $ownCode
     * @return list<string>
     */
    private static function handlerMethodsFrom(string $entry, array $edges, array $ownCode): array
    {
        $reached = [$entry => true];
        $waiting = [$entry];

        while ($waiting !== []) {
            $method = array_pop($waiting);

            foreach (self::listedAt($edges, $method) as $call) {
                $isOwn = isset($ownCode[explode('::', $call['to'])[0]]);

                if ($isOwn && ! isset($reached[$call['to']])) {
                    $reached[$call['to']] = true;
                    $waiting[] = $call['to'];
                }
            }
        }

        return array_keys($reached);
    }

    /**
     * The class, its parents and every trait they use.
     *
     * @return array<string, true>
     */
    private static function handlerCodeOf(string $handler): array
    {
        $classes = [$handler, ...array_values(class_parents($handler) ?: [])];
        $code = [];

        foreach ($classes as $class) {
            $code[$class] = true;

            foreach (self::traitsOf($class) as $trait) {
                $code[$trait] = true;
            }
        }

        return $code;
    }

    /**
     * @return list<string>
     */
    private static function traitsOf(string $class): array
    {
        $traits = array_values(class_uses($class) ?: []);

        foreach ($traits as $trait) {
            array_push($traits, ...self::traitsOf($trait));
        }

        return $traits;
    }

    /**
     * The method a call on an interface runs: the class the container binds to it, or the interface when it binds
     * none or a factory.
     */
    private static function boundOf(string $target): string
    {
        [$class, $method] = explode('::', $target, 2);

        if (! interface_exists($class) || ! self::isJournalCode($class)) {
            return $target;
        }

        $concrete = self::concreteOf($class);

        return $concrete === null ? $target : CallGraphScan::codeOwnerOf($concrete, $method)."::{$method}";
    }

    private static function concreteOf(string $interface): string|null
    {
        $binding = app()->getBindings()[$interface]['concrete'] ?? null;

        if (! $binding instanceof Closure) {
            return null;
        }

        $concrete = new ReflectionFunction($binding)->getStaticVariables()['concrete'] ?? null;

        return is_string($concrete) && class_exists($concrete) ? $concrete : null;
    }

    /**
     * Whether a handler may use the type whatever it does: a framework class, a value class or an unjudged type.
     */
    private static function isUnjudged(string $type): bool
    {
        return ! self::isJournalCode($type)
            || str_contains($type, '\\Dtos\\')
            || ! Reflector::exists($type)
            || self::matchesAny($type, self::UNJUDGED);
    }

    private static function isJournalCode(string $type): bool
    {
        return array_any(self::JOURNAL_NAMESPACES, static fn (string $prefix) => str_starts_with($type, $prefix));
    }

    /**
     * The handler, the class and what it does, without where.
     */
    private static function withoutPlace(string $finding): string
    {
        return explode(' (', $finding, 2)[0];
    }
}
