<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use App\Deprecated\Http\Layouts\ListPage\ListPageLayout;
use App\Deprecated\Http\Layouts\Setups\SetupPageLayout;
use App\Deprecated\Http\Layouts\Setups\SetupStepPageLayout;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;
use Tests\Fixtures\PageLayoutBase\Pages\BarePage;

/**
 * Pages of one kind extend one base page: a Vue page that draws a kind's layout is rendered by a page object that
 * extends the base page sending that layout's configuration. A fact is a Vue page with the layouts it draws, or a page
 * object with the component it renders, each of the core or of one domain. Each fault is "path: what is wrong".
 *
 * @extends ArchitectureValidator<array{kind: string, scope: string, name: string, items: list<string>}>
 */
final readonly class PageLayoutBaseValidator extends ArchitectureValidator
{
    /**
     * Each configured layout and the base page object that sends its configuration.
     *
     * @var array<string, class-string>
     */
    private const array BASE_OF_LAYOUT = [
        'ListPageLayout' => ListPageLayout::class,
        'SetupStepPageLayout' => SetupStepPageLayout::class,
        'SetupPageLayout' => SetupPageLayout::class,
    ];

    // ----------[ Rule ]----------

    /**
     * @param  string|null  $root  the folder the pages' paths start from, the project when none
     * @param  list<string>|null  $coreSources  the folders of the page objects of the core's pages, app when none
     */
    public function __construct(private string|null $root = null, private array|null $coreSources = null) {}

    public function key(): string
    {
        return 'page-layout-base:2:'.hash('sha1', serialize([$this->rootFolder(), $this->coreFolders()]));
    }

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

    public function fileNames(): array
    {
        return ['*.vue', '*.php'];
    }

    public function collect(ParsedFile $file): array
    {
        if (str_ends_with($file->path, '.vue')) {
            return $this->pageFacts($file);
        }

        return $this->objectFacts($file);
    }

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

    public function message(): string
    {
        return 'Make the page object of each page drawn on a layout extend that layout\'s base page.';
    }

    /**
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

        return [['kind' => 'page', 'scope' => $scope, 'name' => $name, 'items' => array_values($drawn)]];
    }

    /**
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
                    'items' => [$component],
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

        return $isCore ? 'core' : null;
    }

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

        return ParsedFile::extendsType($class, $base) ? null : "{$path}: {$class} does not extend {$base}";
    }

    // ----------[ Tests ]----------

    /**
     * Pages of one kind extend one base page: a Vue page that draws a kind's layout is rendered by a page object that
     * extends the base page sending that layout's configuration.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            public function test_a_page_drawn_on_a_layout_without_its_base_page_is_found(): void
            {
                $root = dirname(__DIR__, 2).'/Fixtures/PageLayoutBase';

                $expected = [
                    $this->unextendedFault('resources/js/pages/demo/Bare.vue', BarePage::class, SetupStepPageLayout::class),
                    $this->unrenderedFault('resources/js/pages/demo/Unknown.vue', 'demo/Unknown'),
                ];
                $actual = $this->fixtureFaults($root, [$root.'/Pages'], [$root.'/resources', $root.'/Pages']);
                $this->assertSame(
                    $expected,
                    $actual,
                );
            }

            /**
             * @param  list<string>  $coreSources  the folders of the page objects of the core's pages
             * @param  list<string>  $paths  the folders of the pages and of the page objects
             * @return list<string>
             */
            private function fixtureFaults(string $root, array $coreSources, array $paths): array
            {
                $validator = new PageLayoutBaseValidator($root, $coreSources);

                return $validator->validate(ArchitectureTester::findingsByFile($validator, $paths));
            }

            private function unrenderedFault(string $path, string $component): string
            {
                return "{$path}: no page object renders {$component}";
            }

            private function unextendedFault(string $path, string $page, string $base): string
            {
                return "{$path}: {$page} does not extend {$base}";
            }
        };
    }
}
