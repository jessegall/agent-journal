<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Architecture;

use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Bus\Contracts\JournalCommandDispatcher;
use App\Deprecated\States\Contracts\Events\Event as JournalEvent;
use App\Deprecated\Support\Files\FileService;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedMethod;
use App\Engine\Reflection\ReflectedParameter;
use App\Engine\Reflection\Reflector;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Contracts\Resolver;
use App\Deprecated\Support\Resolver\ModelResolver;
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
use Spatie\LaravelData\Data;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\CallGraphScan;
use Tests\Architecture\Support\MethodEffectScan;
use Tests\Architecture\Support\ModelQueryOwnershipScan;
use Tests\Architecture\Support\QueryStartValidator;
use Tests\Architecture\TestCase;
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
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;
use Throwable;
use UnitEnum;

/**
 * A class a command handler uses is idempotent: through every method the handler calls, at any depth, it reads no
 * records, changes none, dispatches no event, job or command, and keeps no state; it may act on the outside (see
 * .ai/guidelines/handler-dependencies.md). It fails on every handler and class.
 */
#[TimeLimit(seconds: 90, reason: 'It builds the call graph of every PHP file of the app and the domains.')]
final class HandlerDependenciesTest extends TestCase
{
    private const string READS_RECORDS = 'reads records';

    private const string CHANGES_RECORDS = 'changes records';

    private const string KEEPS_STATE = 'keeps state';

    private const string DISPATCHES = 'dispatches';

    private const string TAKES_MODEL = 'takes a model';

    private const string FIXTURES = 'tests/Deprecated/Fixtures/HandlerDependencies';

    /**
     * The types a handler may use whatever they do: records and their resolvers, commands, value classes,
     * enums, refusals and other handlers.
     */
    private const array UNJUDGED = [
        Model::class,
        Builder::class,
        Relation::class,
        Resolver::class,
        Command::class,
        Data::class,
        UnitEnum::class,
        Throwable::class,
        CommandHandler::class,
        JournalEvent::class,
    ];

    /**
     * The namespace folders whose classes are not judged: values coming in, models with their traits, resolvers with
     * their traits, and the resolver machinery.
     */
    private const array UNJUDGED_FOLDERS = ['\\Dtos\\', '\\Models\\', '\\Resolvers\\', 'App\\Support\\Resolver\\'];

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

        $locations = array_map(self::withoutLocation(...), self::findingsIn([base_path(self::FIXTURES)]));
        $found = array_values(array_unique($locations));

        $this->assertSame([
            self::findingText($handler, DatabaseReminderStore::class, self::READS_RECORDS),
            self::findingText($handler, ReminderArchiver::class, self::CHANGES_RECORDS),
            self::findingText($handler, ReminderArchiver::class, self::TAKES_MODEL),
            self::findingText($handler, ReminderCounter::class, self::KEEPS_STATE),
            self::findingText($handler, ReminderFinder::class, self::READS_RECORDS),
            self::findingText($handler, ReminderHistory::class, self::READS_RECORDS),
            self::findingText($handler, ReminderHistory::class, self::TAKES_MODEL),
            self::findingText($handler, ReminderLabeler::class, self::TAKES_MODEL),
            self::findingText($handler, ReminderNotifier::class, self::DISPATCHES),
            self::findingText($handler, ReminderNotifier::class, self::TAKES_MODEL),
            self::findingText($handler, ReminderQuery::class, self::READS_RECORDS),
            self::findingText($handler, ReminderSummary::class, self::READS_RECORDS),
            self::findingText($handler, ReminderSummary::class, self::TAKES_MODEL),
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
        $graph = ArchitectureTester::findingsInFolders(CallGraphScan::class, $folders);
        $edges = self::edgesIn($graph);
        $effects = self::effectsReachable($edges, self::directEffectsIn($folders, $graph));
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
    private static function directEffectsIn(array $folders, array $graph): array
    {
        $direct = [];
        $changes = self::changesIn($graph);
        $modelTraits = self::modelTraitsIn($graph);
        $injected = self::injectedTypesIn($graph);

        foreach (ArchitectureTester::findingsInFolders(MethodEffectScan::class, $folders) as $effects) {
            foreach ($effects as $effect) {
                if (self::countsAsEffect($effect['kind'], $effect['from'], $modelTraits, $injected)) {
                    $direct[$effect['from']][self::phraseOf($effect['kind'])] ??= "{$effect['what']} in {$effect['from']}:{$effect['line']}";
                }
            }
        }

        foreach (ArchitectureTester::findingsInFolders(ModelQueryOwnershipScan::class, $folders) as $starts) {
            foreach ($starts as $start) {
                $signature = QueryStartValidator::signatureOf($start);

                if ($signature !== null && $start['kind'] !== 'declares') {
                    $direct[$start['location']][self::READS_RECORDS] ??= "{$signature}:{$start['line']}";
                }
            }
        }

        foreach ($graph as $facts) {
            foreach (array_filter($facts, self::isEdge(...)) as $fact) {
                $sink = self::sinkOf($fact['to'], $changes);

                if ($sink !== null) {
                    $direct[$fact['from']][$sink] ??= "{$fact['to']} in {$fact['from']}:{$fact['line']}";
                }
            }
        }

        return $direct;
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
    private static function classTypeOf(ReflectedParameter $parameter): string
    {
        $classType = $parameter->type()->filter(static fn (DeclaredType $type) => $type->namesClass());

        return $classType->map(static fn (DeclaredType $type) => $type->className())->getOrElse('');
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
        if (! Reflector::isExistingClass($class)) {
            return [];
        }

        $constructor = Reflector::of($class)->constructor();
        $types = [];

        $parameters = $constructor->map(static fn (ReflectedMethod $method) => $method->parameters())->getOrElse([]);
        $classTypes = array_filter(array_map(self::classTypeOf(...), $parameters));

        foreach ($classTypes as $name) {
            $bound = self::isInterface($name) ? self::concreteOf($name) : $name;

            if ($bound !== null && Reflector::isExistingClass($bound)) {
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
            $isModel = Reflector::isExistingClass($class) && Reflector::extendsType($class, Model::class);

            foreach ($isModel ? array_keys(self::handlerCodeOf($class)) : [] as $trait) {
                $traits[$trait] = true;
            }
        }

        return $traits;
    }

    private static function phraseOf(string $effect): string
    {
        return match ($effect) {
            'read' => self::READS_RECORDS,
            'state' => self::KEEPS_STATE,
            default => self::DISPATCHES,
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
            isset($changes[$target]) => self::CHANGES_RECORDS,
            ! Reflector::exists($class) => null,
            self::isRecordCode($class) && in_array($method, self::ELOQUENT_WRITES, true) => self::CHANGES_RECORDS,
            self::isRecordRead($class, $method) => self::READS_RECORDS,
            self::matchesAny($class, self::DISPATCHERS), self::isDispatchableJob($class, $method) => self::DISPATCHES,
            self::matchesAny($class, self::STATE_KEEPERS) => self::KEEPS_STATE,
            default => null,
        };
    }

    private static function isRecordRead(string $class, string $method): bool
    {
        $isResolverTrait = self::isTrait($class) && str_contains($class, '\\Resolvers\\');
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
        return in_array($method, ['dispatch', 'dispatchSync', 'dispatchIf'], true) && self::hasMethod($class, 'dispatch');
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
     * @param  array<string, array<string, string>>  $direct
     * @return array<string, array<string, string>>
     */
    private static function effectsReachable(array $edges, array $direct): array
    {
        $callers = self::callersOf($edges);
        $effects = $direct;
        $waiting = array_keys($direct);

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
        $handlerCode = self::handlerCodeOf($handler);
        $findings = [];

        foreach (self::handlerMethodsFrom($entry, $edges, $handlerCode) as $method) {
            foreach (self::listedAt($edges, $method) as $call) {
                $class = explode('::', $call['to'])[0];
                $isDependency = ! isset($handlerCode[$class]) && ! self::isUnjudged($class) && ! self::isOutside($call['to']);

                if (! $isDependency) {
                    continue;
                }

                foreach (self::listedAt($effects, $call['to']) as $phrase => $where) {
                    $findings[] = self::findingText($handler, $class, $phrase)." ({$where})";
                }

                foreach (self::modelParametersOf($call['to']) as $parameter) {
                    $findings[] = self::findingText($handler, $class, self::TAKES_MODEL)." ({$call['to']} \${$parameter})";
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

        if (! self::hasMethod($class, $method)) {
            return [];
        }

        $names = [];

        foreach (Reflector::of($class)->method($method)->parameters() as $parameter) {
            $classNames = $parameter->type()->map(static fn (DeclaredType $type) => $type->classNames())->getOrElse([]);

            if (array_any($classNames, self::isModelClass(...))) {
                $names[] = $parameter->name();
            }
        }

        return $names;
    }

    private static function isModelClass(string $class): bool
    {
        return Reflector::extendsType($class, Model::class);
    }

    private static function isInterface(string $name): bool
    {
        return Reflector::exists($name) && Reflector::of($name)->isInterface();
    }

    private static function isTrait(string $name): bool
    {
        return Reflector::exists($name) && Reflector::of($name)->isTrait();
    }

    /**
     * @phpstan-assert-if-true class-string $class
     */
    private static function hasMethod(string $class, string $method): bool
    {
        return Reflector::exists($class) && Reflector::of($class)->hasMethod($method);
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
     * @param  array<string, true>  $handlerCode
     * @return list<string>
     */
    private static function handlerMethodsFrom(string $entry, array $edges, array $handlerCode): array
    {
        $reached = [$entry => true];
        $waiting = [$entry];

        while ($waiting !== []) {
            $method = array_pop($waiting);

            foreach (self::listedAt($edges, $method) as $call) {
                $isHandlerCode = isset($handlerCode[explode('::', $call['to'])[0]]);

                if ($isHandlerCode && ! isset($reached[$call['to']])) {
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
                $code[$trait->name()] = true;
            }
        }

        return $code;
    }

    /**
     * @return list<Reflector<object>>
     */
    private static function traitsOf(string $class): array
    {
        return Reflector::exists($class) ? Reflector::of($class)->allTraits() : [];
    }

    /**
     * The method a call on an interface runs: the class the container binds to it, or the interface when it binds
     * none or a factory.
     */
    private static function boundOf(string $target): string
    {
        [$class, $method] = explode('::', $target, 2);

        if (! self::isInterface($class) || ! self::isJournalCode($class)) {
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

        $concrete = Reflector::capturedBy($binding, 'concrete')->getOrElse(null);

        return is_string($concrete) && Reflector::isExistingClass($concrete) ? $concrete : null;
    }

    /**
     * Whether a handler may use the type whatever it does: a framework class, a value class or an unjudged type.
     */
    private static function isUnjudged(string $type): bool
    {
        return ! self::isJournalCode($type)
            || self::isInUnjudgedFolder($type)
            || ! Reflector::exists($type)
            || self::matchesAny($type, self::UNJUDGED);
    }

    /**
     * Whether the type lives where the rule does not reach: a Dto, a model or its traits, a resolver or its traits,
     * or the resolver machinery.
     */
    private static function isInUnjudgedFolder(string $type): bool
    {
        return array_any(self::UNJUDGED_FOLDERS, static fn (string $folder) => str_contains($type, $folder));
    }

    private static function isJournalCode(string $type): bool
    {
        return array_any(self::JOURNAL_NAMESPACES, static fn (string $prefix) => str_starts_with($type, $prefix));
    }

    /**
     * The handler, the class and what it does, without where.
     */
    private static function findingText(string $handler, string $class, string $phrase): string
    {
        return "{$handler} uses {$class}: {$phrase}";
    }

    private static function withoutLocation(string $finding): string
    {
        return explode(' (', $finding, 2)[0];
    }
}
