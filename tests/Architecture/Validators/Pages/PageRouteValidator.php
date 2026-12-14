<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use Override;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Domains\PageRouteMover;

/**
 * A routes file that names a page: a page carries its own route and its domain lists it, so a routes file names only
 * controllers. Each fault is "line<TAB>ShelfIndexPage".
 *
 * @extends CodeValidator<string>
 */
final readonly class PageRouteValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'page-route:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (! str_ends_with($file->path, 'routes/web.php')) {
            return [];
        }

        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassConstFetch::class) as $constant) {
            $name = $constant->class instanceof Name ? $constant->class->getLast() : '';

            if (str_ends_with($name, 'Page')) {
                $faults["{$constant->getStartLine()}\t{$name}"] = true;
            }
        }

        return array_keys($faults);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Let a page carry its own address with #[Route(...)] and list it in its domain\'s screens(), not in a routes '
            .'file. Move them all with php tools/refactor page-routes --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new PageRouteMover();
    }

    // ----------[ Tests ]----------

    /**
     * A page named in a routes file is found once a line, and a controller is not.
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
                        'each page a routes file names is found, and a controller is not',
                        [
                            'tests/Fixtures/RefactorTools/PageRoutes/routes/web.php',
                        ],
                        [
                            "10\tShelfIndexPage",
                            "11\tShelfBooksPage",
                        ],
                    ),
                ];
            }
        };
    }
}
