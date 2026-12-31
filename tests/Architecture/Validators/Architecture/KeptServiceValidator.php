<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use App\Engine\Bus\Contracts\CommandBus;
use Illuminate\Bus;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Bus\QueueingDispatcher;
use Override;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\FollowedMethodValidator;

/**
 * A class made once for the whole program that asks for a service made for each request: it would hold on to that of the
 * request, or of the server itself, it was made in. Each finding is "file:line<TAB>class asks for service".
 *
 * @phpstan-type KeptClass array{class: string, location: string, asks: list<string>}
 * @phpstan-type KeptFacts array{classes: list<KeptClass>, kept: list<string>, scoped: list<string>}
 *
 * @extends CodeValidator<KeptFacts>
 */
final readonly class KeptServiceValidator extends CodeValidator
{
    /**
     * The services for each request that carry no mark of their own: the bus of the jobs and that of the commands.
     */
    private const array BUSES = [
        Bus\Dispatcher::class,
        Dispatcher::class,
        QueueingDispatcher::class,
        CommandBus::class,
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'kept-services:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $scoped = self::boundWith('scoped', $file);
        $kept = self::boundWith('singleton', $file);
        $classes = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            $name = (string) $class->namespacedName;

            if (FollowedMethodValidator::hasAttribute($class->attrGroups, 'Scoped')) {
                $scoped[] = $name;
            }

            if (FollowedMethodValidator::hasAttribute($class->attrGroups, 'Singleton')) {
                $kept[] = $name;
            }

            $asks = $class instanceof Class_ ? self::askedBy($class) : [];

            if ($asks !== []) {
                $classes[] = [
                    'class' => $name,
                    'location' => "{$file->path}:{$class->name?->getStartLine()}",
                    'asks' => $asks,
                ];
            }
        }

        if ($classes === [] && $scoped === [] && $kept === []) {
            return [];
        }

        return [
            [
                'classes' => $classes,
                'kept' => $kept,
                'scoped' => $scoped,
            ],
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $all = array_merge([], ...array_values($facts));
        $scoped = [...self::BUSES, ...array_merge([], ...array_column($all, 'scoped'))];
        $kept = array_flip(array_merge([], ...array_column($all, 'kept')));
        $findings = [];

        foreach (array_merge([], ...array_column($all, 'classes')) as $class) {
            if (! isset($kept[$class['class']])) {
                continue;
            }

            foreach (array_intersect($class['asks'], $scoped) as $service) {
                $findings[] = "{$class['location']}\t{$class['class']} asks for {$service}";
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
        return 'A class that is made once for the program outlives each request. Take the service from the container of '
            .'the request where it is used, Container::getInstance()->make(...), or mark the class with #[Scoped]';
    }

    /**
     * The classes the constructor asks for.
     *
     * @return list<string>
     */
    private static function askedBy(Class_ $class): array
    {
        $asked = [];

        foreach ($class->getMethod('__construct')?->getParams() ?? [] as $parameter) {
            if ($parameter->type instanceof Name) {
                $asked[] = CodebaseTree::resolvedNameOf($parameter->type);
            }
        }

        return $asked;
    }

    /**
     * The classes a service provider names in its calls of the method.
     *
     * @return list<string>
     */
    private static function boundWith(string $method, ParsedFile $file): array
    {
        if (! str_ends_with($file->path, 'ServiceProvider.php')) {
            return [];
        }

        $bound = [];

        foreach (NodeIndex::findInstanceOf($file->statements, MethodCall::class) as $call) {
            if (! $call->name instanceof Identifier || $call->name->toString() !== $method) {
                continue;
            }

            $service = $call->args[0]->value ?? null;

            if ($service instanceof ClassConstFetch && $service->class instanceof Name) {
                $bound[] = CodebaseTree::resolvedNameOf($service->class);
            }
        }

        return $bound;
    }

    // ----------[ Tests ]----------

    /**
     * A kept class that asks for a service of the request or for a bus is found; one that asks for neither, and a class
     * of the request itself, are not.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            private const string FIXTURE = 'tests/Fixtures/KeptServices/Library.php';

            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                $catalogue = 'Tests\\Fixtures\\KeptServices\\ShelfCatalogue';
                $books = 'Tests\\Fixtures\\KeptServices\\ReturnedBooks';

                return [
                    new FixtureCase('a kept class that holds a service of one request is found', [self::FIXTURE], [
                        self::FIXTURE.":16\t{$catalogue} asks for Tests\\Fixtures\\KeptServices\\SignedInReader",
                        self::FIXTURE.":22\t{$books} asks for Illuminate\\Contracts\\Bus\\Dispatcher",
                    ]),
                ];
            }
        };
    }
}
