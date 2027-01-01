<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\ShortLivedContainerRunner;
use App\Engine\Http\Contracts\PrivateHttpClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Http\Client;
use Illuminate\Process;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Support\Facades;
use Illuminate\Support\Str;
use Override;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Interface_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds a job on the default queue, which delivers messages, that is given something that asks Docker, Git or another
 * service. Each finding is "path:line Job asks Sink".
 *
 * @extends CodeValidator<array{name: string, line: int, isInterface: bool, parents: list<string>,
 *     given: list<string>, handled: list<string>, hasLine: bool}>
 */
final readonly class MessageLineValidator extends CodeValidator
{
    /**
     * The jobs that stay on the default queue although they can reach outside, each with why.
     */
    private const array LEFT = [
        'domain/Core/Agents/src/Jobs/DeliverMessage.php' => 'Is the delivery: asks only which image a start needs.',
        'domain/Core/Agents/src/Jobs/EndLateStarts.php' => 'Says why a start is late, so never waits behind a backup.',
        'domain/Core/Agents/src/Jobs/FailEachLostStart.php' => 'Says that a start was lost, so never waits.',
        'domain/Core/Agents/src/Jobs/LookForFirstAnswer.php' => 'Says in the chat that the provider is silent.',
        'domain/Machines/src/Jobs/FetchWantedProgram.php' => 'Reads the shipped version; FetchProgram downloads.',
        'domain/Machines/src/Jobs/TellConnections.php' => 'Asks our own service while a machine waits.',
    ];

    /**
     * What asks Docker, runs a program such as Git, or sends a request. Git runs in containers of its own.
     */
    private const array OUTSIDE = [
        DockerService::class,
        ShortLivedContainerRunner::class,
        PrivateHttpClient::class,
        Client\Factory::class,
        Process\Factory::class,
        Facades\Http::class,
        Facades\Process::class,
    ];

    /**
     * The most implementations of a contract that are followed; one with more is chosen when the program runs.
     */
    private const int IMPLEMENTATION_LIMIT = 3;

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'message-line:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $classes = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            $classes[] = self::factsOf($class);
        }

        return $classes;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $classes = [];
        $implementations = [];

        foreach (array_merge([], ...array_values($facts)) as $class) {
            $classes[$class['name']] = $class;

            foreach ($class['parents'] as $parent) {
                $implementations[$parent][] = $class['name'];
            }
        }

        $findings = [];

        foreach ($facts as $path => $inFile) {
            $file = Str::after($path, base_path().'/');
            $found = self::findingsIn($inFile, $classes, $implementations);

            if (! isset(self::LEFT[$file])) {
                $named = array_map(static fn (string $finding): string => "{$file}:{$finding}", $found);

                array_push($findings, ...$named);
            } elseif ($found === []) {
                $findings[] = "{$file} no longer reaches outside from the default queue: take it out of LEFT";
            }
        }

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A message waits behind every job of the default queue. Give this job a line of its own, such as '
            ."#[Queue('long'), Connection('long')], or add it to LEFT with why it can't wait and is quick.";
    }

    /**
     * What the rule needs to know of one class.
     *
     * @return array{name: string, line: int, isInterface: bool, parents: list<string>, given: list<string>,
     *     handled: list<string>, hasLine: bool}
     */
    private static function factsOf(ClassLike $class): array
    {
        return [
            'name' => $class->namespacedName?->toString() ?? '',
            'line' => $class->getStartLine(),
            'isInterface' => $class instanceof Interface_,
            'parents' => self::parentsOf($class),
            'given' => self::parameterTypesOf($class, '__construct'),
            'handled' => self::parameterTypesOf($class, 'handle'),
            'hasLine' => self::namesALine($class),
        ];
    }

    /**
     * The classes, interfaces and traits the class builds on.
     *
     * @return list<string>
     */
    private static function parentsOf(ClassLike $class): array
    {
        $names = [];

        foreach ($class->getTraitUses() as $use) {
            array_push($names, ...$use->traits);
        }

        if ($class instanceof Class_) {
            array_push($names, ...$class->implements);
            array_push($names, ...array_filter([$class->extends]));
        }

        if ($class instanceof Interface_) {
            array_push($names, ...$class->extends);
        }

        return array_values(array_map(static fn (Name $name): string => $name->toString(), $names));
    }

    /**
     * The classes the method of that name takes.
     *
     * @return list<string>
     */
    private static function parameterTypesOf(ClassLike $class, string $method): array
    {
        $types = [];

        foreach ($class->getMethod($method)?->params ?? [] as $parameter) {
            if ($parameter->type instanceof Name) {
                $types[] = $parameter->type->toString();
            }
        }

        return $types;
    }

    /**
     * Whether the class names the connection its jobs go to.
     */
    private static function namesALine(ClassLike $class): bool
    {
        foreach ($class->getProperties() as $property) {
            foreach ($property->props as $item) {
                if ($item->name->toString() === 'connection' && $item->default !== null) {
                    return true;
                }
            }
        }

        $calls = NodeIndex::findInstanceOf($class->getMethod('__construct')?->stmts ?? [], MethodCall::class);

        foreach ($calls as $call) {
            if ($call->name instanceof Identifier && $call->name->toString() === 'onConnection') {
                return true;
            }
        }

        $attributes = array_merge([], ...array_column($class->attrGroups, 'attrs'));

        return array_any(
            $attributes,
            static fn (Attribute $attribute): bool => $attribute->name->toString() === Connection::class,
        );
    }

    /**
     * The findings for the classes of one file, each as "line Job asks Sink".
     *
     * @param  list<array<string, mixed>>  $inFile
     * @param  array<string, array<string, mixed>>  $classes
     * @param  array<string, list<string>>  $implementations
     * @return list<string>
     */
    private static function findingsIn(array $inFile, array $classes, array $implementations): array
    {
        $findings = [];

        foreach ($inFile as $class) {
            $lineage = self::lineageOf($class['name'], $classes);

            if ($class['isInterface'] || ! in_array(ShouldQueue::class, $lineage, true)) {
                continue;
            }

            $members = array_values(array_intersect_key($classes, array_flip($lineage)));

            if (array_any($members, static fn (array $member): bool => $member['hasLine'])) {
                continue;
            }

            $handled = array_merge([], ...array_column($members, 'handled'));

            foreach (self::outsideReachedFrom($handled, $classes, $implementations) as $sink) {
                $short = Str::afterLast($class['name'], '\\');
                $asked = Str::afterLast($sink, '\\');

                $findings[] = "{$class['line']} {$short} asks {$asked}";
            }
        }

        return $findings;
    }

    /**
     * The class itself and everything it builds on.
     *
     * @param  array<string, array<string, mixed>>  $classes
     * @return list<string>
     */
    private static function lineageOf(string $name, array $classes): array
    {
        $lineage = [$name];

        for ($next = 0; $next < count($lineage); $next++) {
            foreach ($classes[$lineage[$next]]['parents'] ?? [] as $parent) {
                if (! in_array($parent, $lineage, true)) {
                    $lineage[] = $parent;
                }
            }
        }

        return $lineage;
    }

    /**
     * The first of what is outside that the types reach through their constructors; none or one.
     *
     * @param  list<string>  $types
     * @param  array<string, array<string, mixed>>  $classes
     * @param  array<string, list<string>>  $implementations
     * @return list<string>
     */
    private static function outsideReachedFrom(array $types, array $classes, array $implementations): array
    {
        $seen = array_fill_keys($types, true);
        $waiting = $types;

        for ($next = 0; $next < count($waiting); $next++) {
            $type = $waiting[$next];

            if (in_array($type, self::OUTSIDE, true)) {
                return [$type];
            }

            foreach (self::neededBy($type, $classes, $implementations) as $needed) {
                if (! isset($seen[$needed])) {
                    $seen[$needed] = true;
                    $waiting[] = $needed;
                }
            }
        }

        return [];
    }

    /**
     * What making one of the type needs: the constructor of a class, the implementations of a contract.
     *
     * @param  array<string, array<string, mixed>>  $classes
     * @param  array<string, list<string>>  $implementations
     * @return list<string>
     */
    private static function neededBy(string $type, array $classes, array $implementations): array
    {
        if (! isset($classes[$type])) {
            return [];
        }

        if (! $classes[$type]['isInterface']) {
            return $classes[$type]['given'];
        }

        $known = $implementations[$type] ?? [];

        return count($known) > self::IMPLEMENTATION_LIMIT ? [] : $known;
    }

    // ----------[ Tests ]----------

    /**
     * A job that reaches Docker, Git or an HTTP request from the default queue is found; one with a line is not.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a job asking Docker, Git or a service from the default queue is found, one with a line is not',
                        ['tests/Fixtures/MessageLineJobs'],
                        [
                            'tests/Fixtures/MessageLineJobs/CloneShelves.php:12 '
                                .'CloneShelves asks ShortLivedContainerRunner',
                            'tests/Fixtures/MessageLineJobs/CountShelfContainers.php:13 '
                                .'CountShelfContainers asks DockerService',
                            'tests/Fixtures/MessageLineJobs/OrderShelves.php:13 OrderShelves asks Factory',
                        ],
                    ),
                ];
            }
        };
    }
}
