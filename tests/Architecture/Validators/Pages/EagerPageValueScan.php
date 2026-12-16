<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use Override;
use PhpParser\Node;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\UnionType;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Every page prop whose value is not a scalar but whose type names no lazy: a partial reload that leaves such a prop out
 * still works out its value. Optional holds nothing, so it counts as a scalar; Spatie's plain Lazy counts as eager, as
 * the page's Resolver reads it at once.
 *
 * @extends CodeValidator<array{line: int, fault: string}>
 */
final readonly class EagerPageValueScan extends CodeValidator
{
    /**
     * The scalar types.
     */
    private const array SCALAR_TYPES = [
        'string',
        'int',
        'float',
        'bool',
        'null',
        'true',
        'false',
        'Optional',
    ];

    /**
     * The lazy types.
     */
    private const array LAZY_TYPES = [
        'ClosureLazy',
        'InertiaLazy',
        'InertiaDeferred',
        'OptionalProp',
        'DeferProp',
        'OnceProp',
        'MergeProp',
        'AlwaysProp',
        'LiveProp',
        'ScrollProp',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'eager-page-values-1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            array_push($results, ...self::faultsOf($class));
        }

        return $results;
    }

    /**
     * @param  Class_  $class
     * @return list<array{line: int, fault: string}>
     */
    private static function faultsOf(Class_ $class): array
    {
        if (! self::isPage($class)) {
            return [];
        }

        $results = [];

        $declared = [
            ...self::promotedParameters($class),
            ...$class->getProperties(),
        ];

        $properties = array_filter($declared, self::isSentValue(...));

        foreach ($properties as $property) {
            if (self::isLazyOrScalar($property->type)) {
                continue;
            }

            $results[] = [
                'line' => $property->getStartLine(),
                'fault' => self::faultOf($property->type),
            ];
        }

        return $results;
    }

    /**
     * A page object: it extends the root page object, a layout or another page.
     */
    private static function isPage(Class_ $class): bool
    {
        $parent = $class->extends?->getLast() ?? '';

        return $parent === 'PageObject' || str_ends_with($parent, 'Layout') || str_ends_with($parent, 'Page');
    }

    /**
     * A public instance property the page sends: not static and not hidden from the browser.
     */
    private static function isSentValue(Param|Property $property): bool
    {
        $isStatic = $property instanceof Property && $property->isStatic();

        return $property->isPublic() && ! $isStatic && ! self::isHidden($property);
    }

    /**
     * @param  Param|Property  $property
     * @return bool
     */
    private static function isHidden(Param|Property $property): bool
    {
        foreach ($property->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->getLast() === 'Hidden') {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param  Node|null  $type
     * @return bool
     */
    private static function isLazyOrScalar(Node|null $type = null): bool
    {
        $members = self::membersOf($type);
        $isScalar = $members !== [] && array_diff($members, self::SCALAR_TYPES) === [];

        return $isScalar || array_intersect($members, self::LAZY_TYPES) !== [];
    }

    /**
     * @param  Node|null  $type
     * @return string
     */
    private static function faultOf(Node|null $type = null): string
    {
        if (in_array('Lazy', self::membersOf($type), true)) {
            return 'typed Lazy, which the page reads at once: type it ClosureLazy or an Inertia prop';
        }

        return 'holds more than a scalar but is read at once: type it ClosureLazy or an Inertia prop';
    }

    /**
     * The type names a property's type is made of, by their short name; none for an untyped property.
     *
     * @param  Node|null  $type
     * @return list<string>
     */
    private static function membersOf(Node|null $type = null): array
    {
        return match (true) {
            $type instanceof UnionType => array_merge(...array_map(self::membersOf(...), $type->types)),
            $type instanceof NullableType => [
                'null',
                ...self::membersOf($type->type),
            ],
            $type instanceof Name => [$type->getLast()],
            $type instanceof Identifier => [$type->toLowerString()],
            default => [],
        };
    }

    /**
     * @param  Class_  $class
     * @return list<Param>
     */
    private static function promotedParameters(Class_ $class): array
    {
        $constructor = $class->getMethod('__construct');

        if (! $constructor instanceof ClassMethod) {
            return [];
        }

        return array_values(array_filter($constructor->params, self::isPromoted(...)));
    }

    /**
     * @param  Param  $parameter
     * @return bool
     */
    private static function isPromoted(Param $parameter): bool
    {
        return $parameter->flags !== 0;
    }

    // ----------[ Tests ]----------

    /**
     * Every page prop that holds more than a scalar is lazy (ClosureLazy or an Inertia prop type), so a partial reload
     * never works out a prop it does not send; only a string, number, boolean or null may be plain.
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
                    new FixtureCase('a plain object a plain lazy a plain list and a promoted object are listed', [
                        'tests/Fixtures/LazyPageObjects',
                        'tests/Fixtures/LazyPageObjects/NotePage.php',
                    ], [
                        [
                            'line' => 50,
                            'fault' => 'holds more than a scalar but is read at once: type it ClosureLazy or an Inertia prop',
                        ],
                        [
                            'line' => 18,
                            'fault' => 'holds more than a scalar but is read at once: type it ClosureLazy or an Inertia prop',
                        ],
                        [
                            'line' => 22,
                            'fault' => 'typed Lazy, which the page reads at once: type it ClosureLazy or an Inertia prop',
                        ],
                        [
                            'line' => 26,
                            'fault' => 'holds more than a scalar but is read at once: type it ClosureLazy or an Inertia prop',
                        ],
                    ]),
                ];
            }

            #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
            public function test_every_page_value_beyond_a_scalar_is_lazy(): void
            {
                $folders = [
                    base_path('app'),
                    ...DomainFileReader::domainCode(),
                ];

                $this->assertNoResults($this->faultsIn($folders));
            }

            public function test_a_plain_object_a_plain_lazy_a_plain_list_and_a_promoted_object_are_listed(): void
            {
                $faults = $this->faultsIn([base_path('tests/Fixtures/LazyPageObjects')]);
                $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);

                sort($locations);

                $this->assertSame([
                    'tests/Fixtures/LazyPageObjects/NotePage.php:18',
                    'tests/Fixtures/LazyPageObjects/NotePage.php:22',
                    'tests/Fixtures/LazyPageObjects/NotePage.php:26',
                    'tests/Fixtures/LazyPageObjects/NotePage.php:50',
                ], $locations);
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function faultsIn(array $folders): array
            {
                $faults = [];

                foreach (CodeValidatorRegistry::findingsInFolders(EagerPageValueScan::class, $folders) as $path => $results) {
                    foreach ($results as $result) {
                        $faults[] = str_replace(base_path().'/', '', $path).":{$result['line']}\t{$result['fault']}";
                    }
                }

                return $faults;
            }
        };
    }
}
