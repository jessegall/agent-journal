<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use App\Http\Layouts\GalleryPageLayout;
use App\Http\Layouts\ListPageLayout;
use Domain\Chat\Http\Layouts\ChatPageLayout;
use Override;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Fixtures\PageLayoutBase\Pages\BarePage;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Pages of one kind extend one base page: a Vue page that draws a kind's layout is rendered by a page object that
 * extends the base page sending that layout's configuration. A fact is a Vue page with the layouts it draws, or a page
 * object with the component it renders, each of the core or of one domain. Each fault is "path: what is wrong".
 *
 * @extends CodeValidator<array{kind: string, scope: string, name: string, items: list<string>}>
 */
final readonly class PageLayoutBaseValidator extends CodeValidator
{
    /**
     * Each configured layout and the base page object that sends its configuration.
     *
     * @var array<string, class-string>
     */
    private const array BASE_OF_LAYOUT = [
        'ListPageLayout' => ListPageLayout::class,
        'GalleryPageLayout' => GalleryPageLayout::class,
        'ChatPageLayout' => ChatPageLayout::class,
    ];

    // ----------[ Rule ]----------

    /**
     * @param  string|null  $root  the folder the pages' paths start from, the project when none
     * @param  list<string>|null  $coreSources  the folders of the page objects of the core's pages, app when none
     */
    public function __construct(private string|null $root = null, private array|null $coreSources = null) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'page-layout-base:4:'.hash('sha1', serialize([$this->rootFolder(), $this->coreFolders()]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        $root = $this->rootFolder();

        return [
            $root.'/app',
            $root.'/resources/js',
            ...self::pathsMatching($root.'/domain/*/src'),
            ...self::pathsMatching($root.'/domain/*/resources/js'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            '*.vue',
            '*.php',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (str_ends_with($file->path, '.vue')) {
            return $this->pageFacts($file);
        }

        return $this->objectFacts($file);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $all = array_merge([], ...array_values($facts));
        $objects = array_filter($all, fn (array $fact) => $fact['kind'] === 'object');
        $faults = [];

        foreach (array_filter($all, fn (array $fact) => $fact['kind'] === 'page') as $page) {
            foreach ($page['items'] as $layout) {
                $faults[] = self::faultOf($page, self::BASE_OF_LAYOUT[$layout], $objects);
            }
        }

        $faults = array_values(array_filter($faults));

        sort($faults);

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Make the page object of each page drawn on a layout extend that layout\'s base page.';
    }

    /**
     * @param  ParsedFile  $file
     * @return list<array{kind: string, scope: string, name: string, items: list<string>}>
     */
    private function pageFacts(ParsedFile $file): array
    {
        $relative = substr($file->path, strlen($this->rootFolder()) + 1);
        $isPage = self::regexMatch('~^(?:domain/(\w+)/)?resources/js/pages/(.+)\.vue$~', $relative, $location) === 1;

        if (! $isPage || str_contains($relative, '/partials/')) {
            return [];
        }

        $layouts = array_keys(self::BASE_OF_LAYOUT);
        $drawn = array_filter($layouts, fn (string $layout) => self::regexMatch('~<'.$layout.'\b~', $file->code) === 1);

        if ($drawn === []) {
            return [];
        }

        $scope = $location[1] === '' ? 'core' : $location[1];

        $name = $relative."\t".$location[2];

        return [
            [
                'kind' => 'page',
                'scope' => $scope,
                'name' => $name,
                'items' => array_values($drawn),
            ],
        ];
    }

    /**
     * @param  ParsedFile  $file
     * @return list<array{kind: string, scope: string, name: string, items: list<string>}>
     */
    private function objectFacts(ParsedFile $file): array
    {
        $scope = $this->scopeOf($file->path);

        if ($scope === null || self::regexMatch('~COMPONENT|function component\(~', $file->code) !== 1) {
            return [];
        }

        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $component = self::componentOf($class);

            if ($class->namespacedName !== null && $component !== null) {
                $facts[] = [
                    'kind' => 'object',
                    'scope' => $scope,
                    'name' => $class->namespacedName->toString(),
                    'items' => [
                        $component,
                    ],
                ];
            }
        }

        return $facts;
    }

    /**
     * The core, or the domain whose src folder holds the file; none for any other file.
     */
    private function scopeOf(string $path): string|null
    {
        $relative = substr($path, strlen($this->rootFolder()) + 1);

        if (self::regexMatch('~^domain/(\w+)/src/~', $relative, $domain) === 1) {
            return $domain[1];
        }

        $isCore = array_any($this->coreFolders(), fn (string $folder) => str_starts_with($path, $folder.'/'));

        if ($isCore) {
            return 'core';
        }

        return null;
    }

    /**
     * @return string
     */
    private function rootFolder(): string
    {
        return $this->root ?? base_path();
    }

    /**
     * @return list<string>
     */
    private function coreFolders(): array
    {
        return $this->coreSources ?? [$this->rootFolder().'/app'];
    }

    /**
     * The component a page object renders: its COMPONENT constant or what its component() returns as a literal.
     */
    private static function componentOf(Class_ $class): string|null
    {
        foreach (NodeIndex::findInstanceOf($class->stmts, ClassConst::class) as $declaration) {
            foreach ($declaration->consts as $const) {
                if ($const->name->toString() === 'COMPONENT' && $const->value instanceof String_) {
                    return $const->value->value;
                }
            }
        }

        $method = $class->getMethod('component');
        $first = $method instanceof ClassMethod ? ($method->stmts[0] ?? null) : null;

        if ($first instanceof Return_ && $first->expr instanceof String_) {
            return $first->expr->value;
        }

        return null;
    }

    /**
     * @param  array{kind: string, scope: string, name: string, items: list<string>}  $page
     * @param  class-string  $base
     * @param  array<array-key, array{kind: string, scope: string, name: string, items: list<string>}>  $objects
     * @return string|null
     */
    private static function faultOf(array $page, string $base, array $objects): string|null
    {
        [$path, $component] = explode("\t", $page['name']);

        $matches = array_filter(
            $objects,
            fn (array $object) => $object['scope'] === $page['scope'] && $object['items'] === [$component],
        );

        if ($matches === []) {
            return "{$path}: no page object renders {$component}";
        }

        $class = array_values($matches)[0]['name'];

        if (ParsedFile::extendsType($class, $base)) {
            return null;
        }

        return "{$path}: {$class} does not extend {$base}";
    }

    // ----------[ Tests ]----------

    /**
     * Pages of one kind extend one base page: a Vue page that draws a kind's layout is rendered by a page object that
     * extends the base page sending that layout's configuration.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            public function test_a_page_drawn_on_a_layout_without_its_base_page_is_found(): void
            {
                $root = base_path('tests/Fixtures/PageLayoutBase');

                $expected = [
                    $this->unextendedFault('resources/js/pages/demo/Bare.vue', BarePage::class, ListPageLayout::class),
                    $this->unrenderedFault('resources/js/pages/demo/Unknown.vue', 'demo/Unknown'),
                ];

                $actual = $this->fixtureFaults($root, [$root.'/Pages'], [$root.'/resources', $root.'/Pages']);

                $this->assertSame(
                    $expected,
                    $actual,
                );
            }

            /**
             * @param  string  $root
             * @param  list<string>  $coreSources  the folders of the page objects of the core's pages
             * @param  list<string>  $paths  the folders of the pages and of the page objects
             * @return list<string>
             */
            private function fixtureFaults(string $root, array $coreSources, array $paths): array
            {
                $validator = new PageLayoutBaseValidator($root, $coreSources);

                return $validator->validate(CodeValidatorRegistry::findingsByFile($validator, $paths));
            }

            /**
             * @param  string  $path
             * @param  string  $component
             * @return string
             */
            private function unrenderedFault(string $path, string $component): string
            {
                return "{$path}: no page object renders {$component}";
            }

            /**
             * @param  string  $path
             * @param  string  $page
             * @param  string  $base
             * @return string
             */
            private function unextendedFault(string $path, string $page, string $base): string
            {
                return "{$path}: {$page} does not extend {$base}";
            }
        };
    }
}
