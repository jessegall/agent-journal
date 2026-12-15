<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use App\Engine\Reflection\Reflector;
use App\Http\Screens\Attributes\ParentPage;
use App\Http\Screens\Attributes\Route;
use App\Http\Screens\Contracts\ChildScreen;
use Override;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A child page that writes its own address: its address is that of its parent page and its own key, so the parent's is
 * written once. Each fault is "line<TAB>ShelfBooksPage".
 *
 * @extends CodeValidator<string>
 */
final readonly class ChildPageRouteValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'child-page-route:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString() ?? '';

            if ($class->attrGroups === [] || $class->isAbstract() || ! ParsedFile::isLoadable($name)) {
                continue;
            }

            $reflection = ParsedFile::reflectionOf($name);
            $hasRoute = $reflection->hasAttribute(Route::class) && ! self::isNamedParent($reflection, $name);

            if ($hasRoute && ParsedFile::matchesType($name, ChildScreen::class)) {
                $faults[] = "{$class->getStartLine()}\t{$class->name}";
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A child page has no #[Route]: name its parent page with #[ParentPage(...)] on its layout and give its own part '
            .'of the address as its key(), or with #[ChildAddress(...)] where that is not its key.';
    }

    /**
     * Whether the page is the parent its own layout names: the page whose address its siblings stand behind.
     *
     * @param  Reflector<object>  $reflection
     * @param  string  $name
     * @return bool
     */
    private static function isNamedParent(Reflector $reflection, string $name): bool
    {
        foreach ($reflection->classAndParents() as $layout) {
            foreach ($layout->findAttribute(ParentPage::class) as $parent) {
                return $parent->page === $name;
            }
        }

        return false;
    }

    // ----------[ Tests ]----------

    /**
     * A child page with an address of its own is found; one with a key alone and the parent page, also when it is a tab, are not.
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
                        'a child page that writes its own address is found; one with a key alone and the parent page that is also a tab are not',
                        [
                            'tests/Fixtures/ChildPageRoutes',
                        ],
                        [
                            "15\tShelfBooksPage",
                        ],
                    ),
                ];
            }
        };
    }
}
