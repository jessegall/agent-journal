<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Deprecated\Http\Attributes\DataResolver;
use PhpParser\Node;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Property;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

/**
 * The places where a resolver wraps its own value in a lazy or Inertia prop, and the #[DataResolver] properties typed with
 * a bare Lazy that does not say when the value is sent.
 *
 * @extends ArchitectureValidator<array{line: int, fault: string}>
 */
final readonly class ResolverValueScan extends ArchitectureValidator
{
    private const array WRAPPERS = [
        'Lazy',
        'ClosureLazy',
        'InertiaLazy',
        'InertiaDeferred',
        'Inertia',
        'LazyProp',
        'DeferProp',
        'OptionalProp',
        'OnceProp',
        'MergeProp',
        'DeepMergeProp',
        'AlwaysProp',
    ];

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'resolver-values-5';
    }

    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $isResolver = str_ends_with((string) $class->extends?->getLast(), 'Resolver');

            if ($isResolver && ! self::isAttribute($class)) {
                $results = [...$results, ...self::wrapsIn($class)];
            }

            $holders = [
                ...NodeIndex::findInstanceOf($class->stmts, Param::class),
                ...NodeIndex::findInstanceOf($class->stmts, Property::class),
            ];

            foreach ($holders as $holder) {
                if (self::hasResolver($holder) && self::namesBareLazy($holder)) {
                    $results[] = [
                        'line' => $holder->getStartLine(),
                        'fault' => 'type it with the type that says when it is sent, such as InertiaLazy or MergeProp',
                    ];
                }
            }
        }

        return $results;
    }

    /**
     * Whether the class is an attribute, such as the #[DataResolver] attribute itself, which is the one place that wraps a
     * resolver's value.
     */
    private static function isAttribute(Class_ $class): bool
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->getLast() === 'Attribute') {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @return list<array{line: int, fault: string}>
     */
    private static function wrapsIn(Class_ $class): array
    {
        $wraps = [];

        foreach (NodeIndex::find($class->stmts, self::isWrapping(...)) as $node) {
            $wraps[] = [
                'line' => $node->getStartLine(),
                'fault' => 'a resolver returns the value; the #[DataResolver] attribute wraps it',
            ];
        }

        foreach ($class->getMethods() as $method) {
            $returnType = $method->returnType === null ? [] : [$method->returnType];
            $returnNames = NodeIndex::findInstanceOf($returnType, Name::class);
            $isWrapperReturn = array_any($returnNames, self::isWrapper(...));

            if ($isWrapperReturn) {
                $wraps[] = ['line' => $method->getStartLine(), 'fault' => 'a resolver returns the value, not a prop'];
            }
        }

        return $wraps;
    }

    private static function isWrapping(Node $node): bool
    {
        $isMade = $node instanceof StaticCall || $node instanceof New_;

        return $isMade && $node->class instanceof Name && self::isWrapper($node->class);
    }

    private static function isWrapper(Name $name): bool
    {
        return in_array($name->getLast(), self::WRAPPERS, true);
    }

    private static function hasResolver(Param|Property $holder): bool
    {
        foreach ($holder->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->getLast() === class_basename(DataResolver::class)) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function namesBareLazy(Param|Property $holder): bool
    {
        $type = $holder->type === null ? [] : [$holder->type];
        $names = NodeIndex::findInstanceOf($type, Name::class);

        return array_any($names, fn (Name $name): bool => $name->getLast() === 'Lazy');
    }

    // ----------[ Tests ]----------

    /**
     * A resolver resolves a value and never wraps it: the #[Resolver] attribute reads the prop type the property's type
     * names (InertiaLazy, MergeProp, OnceProp and the like) and wraps the value itself (owner 52592, 52593, 52596, 52672).
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('a wrapping resolver and a bare lazy property are listed', ['tests/Deprecated/Fixtures/ResolverValues', 'tests/Deprecated/Fixtures/ResolverValues/NotePages.php'], [['line' => 19, 'fault' => 'a resolver returns the value; the #[Resolver] attribute wraps it'], ['line' => 17, 'fault' => 'a resolver returns the value, not a prop'], ['line' => 35, 'fault' => 'a resolver returns the value; the #[Resolver] attribute wraps it'], ['line' => 42, 'fault' => 'type it with the type that says when it is sent, such as InertiaLazy or MergeProp']])];
            }

            #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
            public function test_no_resolver_wraps_its_value(): void
            {
                $folders = [base_path('app'), ...DomainFileReader::domainCode()];

                $this->assertNoResults($this->faultsIn($folders), 'Let the attribute send it: ');
            }

            public function test_a_wrapping_resolver_and_a_bare_lazy_property_are_listed(): void
            {
                $faults = $this->faultsIn([base_path('tests/Deprecated/Fixtures/ResolverValues')]);
                $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);

                $this->assertSame([
                    'tests/Deprecated/Fixtures/ResolverValues/NotePages.php:17',
                    'tests/Deprecated/Fixtures/ResolverValues/NotePages.php:19',
                    'tests/Deprecated/Fixtures/ResolverValues/NotePages.php:35',
                    'tests/Deprecated/Fixtures/ResolverValues/NotePages.php:42',
                ], $locations);
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function faultsIn(array $folders): array
            {
                $faults = [];

                foreach (ArchitectureTester::findingsInFolders(ResolverValueScan::class, $folders) as $path => $results) {
                    $file = str_replace(base_path().'/', '', $path);

                    foreach ($results as $result) {
                        $faults[] = "{$file}:{$result['line']}\t{$result['fault']}";
                    }
                }

                sort($faults);

                return $faults;
            }
        };
    }
}
