<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use App\Engine\Reflection\Reflector;
use App\Http\Attributes\Scoped;
use App\Http\Pages\PageObject;
use App\Http\Screens\Attributes\Route;
use Override;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A page whose address lies below another page's names the pages above it, so there is always a way back. A page that shares
 * a layout with the page above shows that page beside itself, and a page that says itself whether it has the top bar shows
 * its own way back.
 *
 * @extends CodeValidator<array{page: class-string, address: string, layouts: list<string>, namesItsPath: bool}>
 */
final readonly class PagePathValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'page-path:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $pages = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString() ?? '';

            if (
                $class->attrGroups === []
                || $class->isAbstract()
                || ! ParsedFile::isLoadable($name)
                || ! ParsedFile::extendsType($name, PageObject::class)
            ) {
                continue;
            }

            $reflection = ParsedFile::reflectionOf($name);

            foreach ($reflection->findAttribute(Route::class) as $route) {
                $isPathNamed = $reflection->declaringClassOf('stepsAbove') !== PageObject::class;
                $isBarChosen = $reflection->declaringClassOf('showsTopBar') !== PageObject::class;

                $pages[] = [
                    'page' => $name,
                    'address' => $route->path,
                    'layouts' => $reflection->hasAttribute(Scoped::class) ? [] : self::layoutsOf($name),
                    'namesItsPath' => $isPathNamed || $isBarChosen,
                ];
            }
        }

        return $pages;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $pages = array_merge([], ...array_values($facts));
        $findings = [];

        foreach ($pages as $page) {
            $above = array_filter($pages, self::isAbove(?, $page));

            if (! $page['namesItsPath'] && $above !== []) {
                $findings[] = $page['page'];
            }
        }

        sort($findings);

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A page below another page names the pages above it, so there is a way back: give it stepsAbove() with a '
            .'BreadcrumbData for each, the first page first.';
    }

    /**
     * Whether the first page stands above the second one by its address, without being shown beside it.
     *
     * @param  array{page: class-string, address: string, layouts: list<string>, namesItsPath: bool}  $above
     * @param  array{page: class-string, address: string, layouts: list<string>, namesItsPath: bool}  $page
     * @return bool
     */
    private static function isAbove(array $above, array $page): bool
    {
        return str_starts_with($page['address'], "{$above['address']}/") && array_intersect($above['layouts'], $page['layouts']) === [];
    }

    /**
     * The layouts of the one kind of page it is, without those that pages of every kind share.
     *
     * @param  class-string  $page
     * @return list<string>
     */
    private static function layoutsOf(string $page): array
    {
        $parents = array_slice(ParsedFile::reflectionOf($page)->classAndParents(), 1);
        $layouts = array_map(static fn (Reflector $parent): string => $parent->name(), $parents);
        $root = array_search(PageObject::class, $layouts, true);
        $declared = array_slice($layouts, 0, (int) $root);

        return array_values(array_filter($declared, static fn (string $layout): bool => ! str_starts_with($layout, 'App\\Http\\Layouts\\ListPage')));
    }

    // ----------[ Tests ]----------

    /**
     * A page below a page of another layout needs its path; one beside its list, one that names its path and one with a bar of
     * its own do not.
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
                        'a page below another one without its path is found; a record beside its list and a page that names its path are not',
                        ['tests/Fixtures/PagePaths'],
                        ['Tests\Fixtures\PagePaths\ShelfCleanupPage'],
                    ),
                ];
            }
        };
    }
}
