<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use App\Http\AppContext\AppContextData;
use App\Http\Pages\PageObject;
use Override;
use PhpParser\Node\Identifier;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Property;
use Spatie\LaravelData\Attributes\Hidden;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A page sends no prop under a name the journal keeps for itself, as the journal's own value would take its place. A fact
 * is a class with its parent and the reserved names it sends. Each fault is "file:line class names the prop".
 *
 * @extends CodeValidator<array{name: string, parent: string, path: string, props: array<int, string>}>
 */
final readonly class ReservedPagePropValidator extends CodeValidator
{
    /**
     * What every page receives beside its own props, and what the journal adds to a page it draws.
     */
    private const array RESERVED = [
        'chartReply',
        'childPage',
        'errors',
        'example',
        'health',
        'installation',
        'menuReply',
        'navigation',
        'navigationCounts',
        'navigationCurrent',
        'navigationRows',
        'searchResults',
        'shell',
        'spotlight',
        'system',
        'updateBar',
        'viewer',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'reserved-page-props:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [app_path(), ...self::pathsMatching(base_path('domain/*/src'))];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return ['*.php'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if ($class->namespacedName === null || $class->extends === null) {
                continue;
            }

            $facts[] = [
                'name' => $class->namespacedName->toString(),
                'parent' => $class->extends->toString(),
                'path' => $file->path,
                'props' => self::reservedPropsOf($class),
            ];
        }

        return $facts;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $classes = array_merge([], ...array_values($facts));
        $parents = array_column($classes, 'parent', 'name');
        $faults = [];

        foreach ($classes as $class) {
            if ($class['props'] === [] || ! self::isPage($class['parent'], $parents)) {
                continue;
            }

            foreach ($class['props'] as $line => $prop) {
                $faults[] = "{$class['path']}:{$line} {$class['name']} names a prop {$prop}";
            }
        }

        sort($faults);

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Give the prop another name: the journal keeps this one for itself on every page.';
    }

    /**
     * The reserved names the class sends, by the line that declares each.
     *
     * @param  Class_  $class
     * @return array<int, string>
     */
    private static function reservedPropsOf(Class_ $class): array
    {
        $props = [];
        $declared = $class->getProperties();
        $promoted = $class->getMethod('__construct')?->params ?? [];

        foreach ([...$declared, ...$promoted] as $node) {
            foreach (self::sentNamesOf($node) as $name) {
                if (in_array($name, self::RESERVED, true)) {
                    $props[$node->getStartLine()] = $name;
                }
            }
        }

        return $props;
    }

    /**
     * The names the declaration sends to the page: those of a public one that is not hidden.
     *
     * @param  Property|Param  $node
     * @return list<string>
     */
    private static function sentNamesOf(Property|Param $node): array
    {
        if (! $node->isPublic() || self::isHidden($node)) {
            return [];
        }

        if ($node instanceof Param) {
            if ($node->var->name instanceof Identifier || ! is_string($node->var->name)) {
                return [];
            }

            return [$node->var->name];
        }

        return array_map(static fn ($item): string => $item->name->toString(), $node->props);
    }

    /**
     * Whether the declaration is left out of what the page sends.
     */
    private static function isHidden(Property|Param $node): bool
    {
        foreach ($node->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->toString() === Hidden::class) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Whether a class with this parent is a page object, however far up.
     *
     * @param  string  $parent
     * @param  array<string, string>  $parents
     * @return bool
     */
    private static function isPage(string $parent, array $parents): bool
    {
        while ($parent !== PageObject::class && isset($parents[$parent])) {
            $parent = $parents[$parent];
        }

        return $parent === PageObject::class;
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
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
                    new FixtureCase('a page that names a prop of the journal is caught', ['tests/Fixtures/ReservedPageProps'], [
                        'tests/Fixtures/ReservedPageProps/app/Http/LentShelfPage.php:14 '
                            .'Tests\\Fixtures\\ReservedPageProps\\app\\Http\\LentShelfPage names a prop system',
                        'tests/Fixtures/ReservedPageProps/app/Http/ShelfPage.php:11 '
                            .'Tests\\Fixtures\\ReservedPageProps\\app\\Http\\ShelfPage names a prop example',
                    ]),
                ];
            }

            public function test_the_names_cover_what_every_page_receives(): void
            {
                $shared = array_keys(get_class_vars(AppContextData::class));

                $this->assertSame([], array_values(array_diff($shared, ReservedPagePropValidator::reserved())));
            }

            public function test_a_page_that_names_a_prop_of_the_journal_is_caught(): void
            {
                $folder = base_path('tests/Fixtures/ReservedPageProps');

                $found = CodeValidatorRegistry::findingsByFile(ReservedPagePropValidator::class, [
                    $folder,
                    app_path('Http/Pages'),
                ]);

                $faults = array_merge([], ...array_values($found));

                $this->assertCount(2, $faults, implode("\n", $faults));
            }

            public function test_no_page_of_the_project_names_a_prop_of_the_journal(): void
            {
                $folders = [app_path(), ...DomainFileReader::pathsMatching(base_path('domain/*/src'))];
                $found = CodeValidatorRegistry::findingsByFile(ReservedPagePropValidator::class, $folders);

                $this->assertSame([], array_merge([], ...array_values($found)));
            }
        };
    }

    /**
     * @return list<string>
     */
    public static function reserved(): array
    {
        return self::RESERVED;
    }
}
