<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\TraitUse;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * What picks a page's tab, section, view or panel from a value instead of making each its own child page: a route
 * whose path holds such a value, a read of the chosen tab, and the trait that reads it. And a page resolver named for
 * the record it shows or reads (Shown..., ...ReaderResolver), where the record a page is about comes from a
 * <Resource>PageTargetResolver. And a child page or child page provider that names an enum, a closed list no domain or
 * plugin can add a child to.
 *
 * @extends CodeValidator<array{line: int, fault: string}>
 */
final readonly class ChildPageScan extends CodeValidator
{
    private const array SELECTED_VALUES = ['{tab}', '{section}', '{view}', '{panel}'];

    private const array ROUTE_METHODS = ['get', 'post', 'match', 'any'];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'child-pages-5';
    }

    /**
     * The routes, which name the pages.
     *
     * @return list<string>
     */
    #[Override]
    public function alsoReads(): array
    {
        return [base_path('routes'), ...DomainFileReader::domainFolders('routes')];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::findOfTypes(
            $file->statements,
            [Node\Expr\StaticCall::class],
            self::isRouteWithSelectedValue(...),
        ) as $route) {
            $results[] = [
                'line' => $route->getStartLine(),
                'fault' => 'route picks what it shows from a value: give each its own child page and route',
            ];
        }

        foreach (NodeIndex::findOfTypes(
            $file->statements,
            [Node\Stmt\Class_::class],
            self::isMisnamedPageResolver(...),
        ) as $resolver) {
            $results[] = [
                'line' => $resolver->getStartLine(),
                'fault' => 'page resolver named for what it shows: name it <Resource>PageTargetResolver',
            ];
        }

        if (self::isPageFolder($file->path)) {
            foreach (NodeIndex::findOfTypes(
                $file->statements,
                [Node\Stmt\Class_::class],
                self::isPageReadClass(...),
            ) as $read) {
                $results[] = [
                    'line' => $read->getStartLine(),
                    'fault' => 'a bag of page reads: move each part into the resolver of the page part it fills',
                ];
            }
        }

        $targetRequests = array_filter(
            NodeIndex::findInstanceOf($file->statements, Class_::class),
            self::isTargetRequest(...),
        );

        foreach ($targetRequests as $request) {
            foreach (NodeIndex::find($request->stmts, self::isSelfTargetIdRead(...)) as $read) {
                $results[] = [
                    'line' => $read->getStartLine(),
                    'fault' => 'reads its target\'s id under a name of its own: use targetId() and override idOf()',
                ];
            }
        }

        $childPageClasses = array_filter(
            NodeIndex::findInstanceOf($file->statements, Class_::class),
            self::isChildPageClass(...),
        );

        foreach ($childPageClasses as $class) {
            foreach (NodeIndex::find($class->stmts, self::namesAnEnum(...)) as $type) {
                $results[] = [
                    'line' => $type->getStartLine(),
                    'fault' => 'a child page names an enum, a closed list: let each child page say it itself',
                ];
            }
        }

        foreach (NodeIndex::findOfTypes(
            $file->statements,
            [Node\Expr\MethodCall::class, Node\Stmt\TraitUse::class],
            self::readsSelectedTab(...),
        ) as $read) {
            $results[] = [
                'line' => $read->getStartLine(),
                'fault' => 'reads the chosen tab: make each tab a child page',
            ];
        }

        return $results;
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isRouteWithSelectedValue(Node $node): bool
    {
        if (! $node instanceof StaticCall || ! $node->name instanceof Identifier) {
            return false;
        }

        $isRoute = $node->class instanceof Node\Name && $node->class->getLast() === 'Route';
        $path = $node->args[0]->value ?? null;

        if (! $isRoute || ! in_array($node->name->toString(), self::ROUTE_METHODS, true) || ! $path instanceof String_) {
            return false;
        }

        return array_any(self::SELECTED_VALUES, str_contains($path->value, ?));
    }

    /**
     * A class that is a child page or holds child pages: it implements one of their contracts, or extends a page that does.
     */
    private static function isChildPageClass(Class_ $class): bool
    {
        $contracts = array_map(fn (Node\Name $contract): string => $contract->getLast(), $class->implements);

        $isChildPageContract = array_intersect($contracts, ['ChildPage', 'ChildPageProvider', 'TabPageProvider']) !== [];

        $parent = $class->extends?->getLast() ?? '';

        return $isChildPageContract || str_ends_with($parent, 'ChildPage') || str_ends_with($parent, 'ShowPage');
    }

    /**
     * A type, of a property, a parameter or a returned value, that is one of the project's enums.
     */
    private static function namesAnEnum(Node $node): bool
    {
        return $node instanceof Node\Name\FullyQualified && str_contains($node->toString(), '\\Enums\\');
    }

    /**
     * @param  Class_  $class
     * @return bool
     */
    private static function isTargetRequest(Class_ $class): bool
    {
        return $class->extends?->getLast() === 'TargetFormRequest';
    }

    /**
     * A method of a target request that hands out its target's id or key as text, where targetId() does.
     */
    private static function isSelfTargetIdRead(Node $node): bool
    {
        if (! $node instanceof ClassMethod || ! $node->returnType instanceof Identifier) {
            return false;
        }

        $name = $node->name->toString();
        $isIdName = str_starts_with($name, 'target') && (str_ends_with($name, 'Id') || str_ends_with($name, 'Key'));

        return $isIdName && $name !== 'targetId' && $node->returnType->toString() === 'string';
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isMisnamedPageResolver(Node $node): bool
    {
        if (! $node instanceof Class_ || $node->name === null || ! str_ends_with((string) $node->extends?->getLast(), 'Resolver')) {
            return false;
        }

        $name = $node->name->toString();

        return str_starts_with($name, 'Shown') || str_ends_with($name, 'ReaderResolver');
    }

    /**
     * Whether the file is in a page's own folder, where a page's parts are read by its resolvers.
     */
    private static function isPageFolder(string $path): bool
    {
        return str_contains($path, '/Http/View/') || str_contains($path, '/Http/Pages/');
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isPageReadClass(Node $node): bool
    {
        if (! $node instanceof Class_ || $node->name === null) {
            return false;
        }

        $name = $node->name->toString();

        return str_ends_with($name, 'Read') || str_ends_with($name, 'Reader');
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function readsSelectedTab(Node $node): bool
    {
        if ($node instanceof MethodCall && $node->name instanceof Identifier) {
            return $node->name->toString() === 'selectedTab';
        }

        if ($node instanceof TraitUse) {
            return array_any($node->traits, fn (Node\Name $trait): bool => $trait->getLast() === 'ReadsSelectedTab');
        }

        return false;
    }

    // ----------[ Tests ]----------

    /**
     * Every tab, section, view and panel of a page is a child page of its own, with its own class, route and props, that
     * extends the page it fills: no route picks what it shows from a value, and nothing reads a chosen tab. The record a
     * page is about comes from a <Resource>PageTargetResolver, never a resolver named for what it shows.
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
                    new FixtureCase('a selected value a tab read a misnamed resolver and an enum on a child page are listed and the right ones not', [
                        'tests/Fixtures/ChildPages',
                        'tests/Fixtures/ChildPages/Http/View/RecordPageRead.php',
                        'tests/Fixtures/ChildPages/PageResolvers.php',
                        'tests/Fixtures/ChildPages/PanelPages.php',
                        'tests/Fixtures/ChildPages/RecordRequest.php',
                        'tests/Fixtures/ChildPages/TargetRequests.php',
                        'tests/Fixtures/ChildPages/routes.php',
                    ], [
                        [
                            'line' => 7,
                            'fault' => 'a bag of page reads: move each part into the resolver of the page part it fills',
                        ],
                        [
                            'line' => 7,
                            'fault' => 'page resolver named for what it shows: name it <Resource>PageTargetResolver',
                        ],
                        [
                            'line' => 9,
                            'fault' => 'a child page names an enum, a closed list: let each child page say it itself',
                        ],
                        [
                            'line' => 9,
                            'fault' => 'reads the chosen tab: make each tab a child page',
                        ],
                        [
                            'line' => 13,
                            'fault' => 'reads the chosen tab: make each tab a child page',
                        ],
                        [
                            'line' => 7,
                            'fault' => 'reads its target\'s id under a name of its own: use targetId() and override idOf()',
                        ],
                        [
                            'line' => 8,
                            'fault' => 'route picks what it shows from a value: give each its own child page and route',
                        ],
                        [
                            'line' => 9,
                            'fault' => 'route picks what it shows from a value: give each its own child page and route',
                        ],
                    ]),
                ];
            }

            #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app, the routes and the domains.')]
            public function test_no_page_picks_its_tab_section_view_or_panel_from_a_value(): void
            {
                $folders = [
                    base_path('app'),
                    base_path('routes'),
                    ...DomainFileReader::domainCode(),
                    ...DomainFileReader::domainFolders('routes'),
                ];

                $this->assertNoResults($this->faultsIn($folders), 'Make each a child page (app/Http/Pages/ChildPages): ');
            }

            public function test_a_selected_value_a_tab_read_a_misnamed_resolver_and_an_enum_on_a_child_page_are_listed_and_the_right_ones_not(): void
            {
                $faults = $this->faultsIn([base_path('tests/Fixtures/ChildPages')]);
                $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);

                sort($locations);

                $this->assertSame([
                    'tests/Fixtures/ChildPages/Http/View/RecordPageRead.php:7',
                    'tests/Fixtures/ChildPages/PageResolvers.php:7',
                    'tests/Fixtures/ChildPages/PanelPages.php:9',
                    'tests/Fixtures/ChildPages/RecordRequest.php:13',
                    'tests/Fixtures/ChildPages/RecordRequest.php:9',
                    'tests/Fixtures/ChildPages/TargetRequests.php:7',
                    'tests/Fixtures/ChildPages/routes.php:8',
                    'tests/Fixtures/ChildPages/routes.php:9',
                ], $locations);
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function faultsIn(array $folders): array
            {
                $faults = [];

                foreach (CodeValidatorRegistry::findingsInFolders(
                    ChildPageScan::class,
                    $folders,
                ) as $path => $results) {
                    foreach ($results as $result) {
                        $faults[] = str_replace(base_path().'/', '', $path).":{$result['line']}\t{$result['fault']}";
                    }
                }

                return $faults;
            }
        };
    }
}
