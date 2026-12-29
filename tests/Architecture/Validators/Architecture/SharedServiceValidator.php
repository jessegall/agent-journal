<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Container\Attributes\Singleton;
use Override;
use PhpParser\Node;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Interface_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Domains\SharedServiceWriter;

/**
 * A readonly service that several constructors ask for and that is not shared within a request. The container then makes
 * it, with all it needs itself, anew for each of them. The contract of a shared class carries #[Scoped] too, as the
 * container asks only the name it is given whether it is shared. Each fault is "location<TAB>class".
 *
 * @phpstan-type AskedClass array{class: string, location: string, isUnshared: bool, isScoped: bool, asks: list<string>}
 * @phpstan-type OpenContract array{contract: string, class: string, location: string}
 * @phpstan-type ServiceFacts array{classes: list<AskedClass>, contracts: array<string, string>, open: list<OpenContract>}
 *
 * @extends CodeValidator<ServiceFacts>
 */
final readonly class SharedServiceValidator extends CodeValidator
{
    /**
     * From how many constructors on a service is shared.
     */
    private const int FEWEST_ASKERS = 3;

    /**
     * The folders of values, which are made with what they hold.
     */
    private const array VALUE_FOLDERS = ['\\Dto\\', '\\Data\\', '\\Events\\', '\\Resources\\'];

    /**
     * How a service provider names the class of a contract.
     */
    private const array BINDING_METHODS = ['bind', 'scoped', 'singleton'];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'shared-services:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        return self::factsOf($file->statements, $file->path);
    }

    /**
     * The classes the container can make with what each asks for, and the contracts that name their class.
     *
     * @param  array<Node>  $statements
     * @param  string  $path
     * @return list<ServiceFacts>
     */
    public static function factsOf(array $statements, string $path): array
    {
        $classes = [];
        $contracts = self::boundIn($statements, $path);
        $open = [];

        foreach (NodeIndex::findInstanceOf($statements, Interface_::class) as $contract) {
            foreach (self::attributesOf($contract, Bind::class) as $bind) {
                $name = (string) $contract->namespacedName;
                $contracts[$name] = self::classStringOf($bind->args[0]->value ?? null);

                if (! self::saysItIsShared($contract)) {
                    $open[] = [
                        'contract' => $name,
                        'class' => $contracts[$name],
                        'location' => "{$path}:{$contract->name?->getStartLine()}",
                    ];
                }
            }
        }

        foreach (NodeIndex::findInstanceOf($statements, Class_::class) as $class) {
            if ($class->namespacedName === null || $class->isAbstract() || ! self::isMadeByContainer($class)) {
                continue;
            }

            $classes[] = [
                'class' => (string) $class->namespacedName,
                'location' => "{$path}:{$class->name?->getStartLine()}",
                'isUnshared' => self::isUnshared($class),
                'isScoped' => self::attributesOf($class, Scoped::class) !== [],
                'asks' => self::askedBy($class),
            ];
        }

        if ($classes === [] && $contracts === []) {
            return [];
        }

        return [
            [
                'classes' => $classes,
                'contracts' => $contracts,
                'open' => $open,
            ],
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $faults = [];

        foreach (self::unsharedIn($facts) as $class => $location) {
            $faults[] = "{$location}\t{$class}";
        }

        return $faults;
    }

    /**
     * The location of each service that is asked for often and not shared, by its class.
     *
     * @param  array<string, list<ServiceFacts>>  $facts
     * @return array<class-string, string>
     */
    public static function unsharedIn(array $facts): array
    {
        $all = array_merge([], ...array_values($facts));
        $contracts = array_merge([], ...array_column($all, 'contracts'));
        $classes = array_merge([], ...array_column($all, 'classes'));
        $askers = [];

        foreach ($classes as $class) {
            foreach (array_unique($class['asks']) as $asked) {
                $service = $contracts[$asked] ?? $asked;
                $askers[$service] = ($askers[$service] ?? 0) + 1;
            }
        }

        $often = static fn (array $class): bool => ($askers[$class['class']] ?? 0) >= self::FEWEST_ASKERS;
        $unshared = array_filter($classes, static fn (array $class): bool => $class['isUnshared'] && $often($class));

        $locations = array_column($unshared, 'location', 'class');
        $shared = [...$locations, ...array_column(array_filter($classes, self::isScoped(...)), 'location', 'class')];

        foreach (array_merge([], ...array_column($all, 'open')) as $contract) {
            if (isset($shared[$contract['class']])) {
                $locations[$contract['contract']] = $contract['location'];
            }
        }

        return $locations;
    }

    /**
     * Whether the class is marked as made once for a request.
     *
     * @param  AskedClass  $class
     */
    private static function isScoped(array $class): bool
    {
        return $class['isScoped'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Mark a readonly service that several classes ask for with #[Scoped], so it is made once for a request: '
            .'php tools/refactor shared-services --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new SharedServiceWriter();
    }

    /**
     * Whether the container can make the class: each value of its constructor is a class or named by an attribute.
     */
    private static function isMadeByContainer(Class_ $class): bool
    {
        $parameters = $class->getMethod('__construct')?->getParams() ?? [];

        return array_all(
            $parameters,
            static fn (Param $parameter): bool => $parameter->type instanceof Name || $parameter->attrGroups !== [],
        );
    }

    /**
     * Whether the class is a readonly service that says nothing of being shared.
     */
    private static function isUnshared(Class_ $class): bool
    {
        $isValue = array_any(
            self::VALUE_FOLDERS,
            static fn (string $folder): bool => str_contains((string) $class->namespacedName, $folder),
        );

        if ($isValue || ! $class->isReadonly()) {
            return false;
        }

        return ! self::saysItIsShared($class);
    }

    /**
     * Whether the class or contract carries an attribute that says how long one object of it lives.
     */
    private static function saysItIsShared(ClassLike $class): bool
    {
        return self::attributesOf($class, Scoped::class) !== [] || self::attributesOf($class, Singleton::class) !== [];
    }

    /**
     * The classes and contracts the constructor asks for.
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
     * The class of each contract a service provider binds.
     *
     * @param  array<Node>  $statements
     * @param  string  $path
     * @return array<string, string>
     */
    private static function boundIn(array $statements, string $path): array
    {
        if (! str_ends_with($path, 'ServiceProvider.php')) {
            return [];
        }

        $bound = [];

        foreach (NodeIndex::findInstanceOf($statements, MethodCall::class) as $call) {
            if ($call->name instanceof Identifier && in_array($call->name->toString(), self::BINDING_METHODS, true)) {
                [$contract, $class] = [$call->args[0]->value ?? null, $call->args[1]->value ?? null];

                $bound[self::classStringOf($contract)] = self::classStringOf($class);
            }
        }

        return array_filter($bound);
    }

    /**
     * The class a `::class` names; an empty name for anything else.
     */
    private static function classStringOf(Node|null $value): string
    {
        return $value instanceof ClassConstFetch && $value->class instanceof Name
            ? CodebaseTree::resolvedNameOf($value->class)
            : '';
    }

    /**
     * The attributes of the class that are of the type.
     *
     * @param  ClassLike  $class
     * @param  class-string  $type
     * @return list<Attribute>
     */
    private static function attributesOf(ClassLike $class, string $type): array
    {
        $attributes = array_merge([], ...array_map(static fn (AttributeGroup $group): array => $group->attrs, $class->attrGroups));

        return array_values(array_filter(
            $attributes,
            static fn (Attribute $attribute): bool => CodebaseTree::resolvedNameOf($attribute->name) === $type,
        ));
    }

    // ----------[ Tests ]----------

    /**
     * A readonly service three constructors ask for is found, also by its contract; a shared one, one that changes, one
     * asked for twice and a value are not.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            private const string FIXTURE = 'tests/Fixtures/SharedServices/Shelves.php';

            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a readonly service that three constructors ask for is found, also behind its contract',
                        [self::FIXTURE],
                        [
                            self::FIXTURE.":20\tTests\\Fixtures\\SharedServices\\ShelfReader",
                            self::FIXTURE.":22\tTests\\Fixtures\\SharedServices\\StoredShelfSource",
                            self::FIXTURE.":13\tTests\\Fixtures\\SharedServices\\ShelfSource",
                        ],
                        leftAfterTool: [],
                    ),
                ];
            }
        };
    }
}
