<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Domains;

use App\CoreClassRegistry;
use App\Engine\Domains\Attributes\Registers;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Screens\Attributes\Route;
use InvalidArgumentException;
use LogicException;
use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Const_;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Moves each Route::page() of a routes file onto its page as #[Route(...)] and among the pages its domain registers. A child
 * screen, whose address stands in its ROUTE constant, only loses that constant; a routes file left empty goes too. Takes
 * no arguments.
 */
final class PageRouteMover extends RefactorTool
{
    /**
     * The address constant.
     */
    private const string ADDRESS_CONSTANT = 'ROUTE';

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->movePageRoutes(...), UnusedImportDropper::class, $this->dropEmptyFiles(...)];
    }

    /**
     * Moves the page routes of every routes file.
     */
    private function movePageRoutes(CodebaseTree $tree): void
    {
        foreach (iterator_to_array($tree->files('Route::page('), false) as $file) {
            if (basename($file->path) !== 'web.php') {
                continue;
            }

            $pages = [];
            $kept = [];

            foreach ($file->statements as $statement) {
                $calls = $statement instanceof Expression ? self::pageRouteCalls($statement->expr) : [];

                if (isset($calls['page'])) {
                    $pages[] = self::movedPage($tree, $calls);
                } else {
                    $kept[] = $statement;
                }
            }

            if ($pages !== []) {
                $file->statements = $kept;

                $file->markChanged();

                self::listPages(self::providerFileOf($tree, $file), $pages);
            }
        }
    }

    /**
     * Deletes each routes file that holds no route any more, and lets its domain name none.
     */
    private function dropEmptyFiles(CodebaseTree $tree): void
    {
        foreach (iterator_to_array($tree->files('Route'), false) as $file) {
            $isRoutesFile = str_ends_with($file->path, '/routes/web.php');

            if (! $isRoutesFile || $file->nodesOf(Expression::class) !== []) {
                continue;
            }

            $provider = self::providerFileOf($tree, $file);
            $method = $provider->nodesOf(Class_::class)[0]->getMethod('routes');

            if ($method !== null) {
                $method->stmts = [new Return_(new Array_([], ['kind' => Array_::KIND_SHORT]))];

                $provider->markChanged();

                $file->delete();
            }
        }
    }

    /**
     * The arguments of each call of a chain that starts at Route::page(), by the call's name; none for another chain.
     *
     * @param  Expr  $expression
     * @return array<string, list<Arg>>
     */
    private static function pageRouteCalls(Expr $expression): array
    {
        $calls = [];

        while ($expression instanceof MethodCall && $expression->name instanceof Identifier) {
            $calls[$expression->name->toString()] = array_values($expression->getArgs());

            $expression = $expression->var;
        }

        $isPageRoute = $expression instanceof StaticCall
            && $expression->name instanceof Identifier
            && $expression->name->toString() === 'page';

        if (! $isPageRoute) {
            return [];
        }

        return [
            ...$calls,
            'page' => array_values($expression->getArgs()),
        ];
    }

    /**
     * Gives the page its route, or takes its address constant away, and returns the page's class name.
     *
     * @param  CodebaseTree  $tree
     * @param  array<string, list<Arg>>  $calls
     * @return string
     */
    private static function movedPage(CodebaseTree $tree, array $calls): string
    {
        [$address, $page] = $calls['page'];

        $notNamed = new InvalidArgumentException('A page route names its page as X::class.');
        $pageName = self::classNamed($page->value)->getOrThrow($notNamed);
        $file = $tree->declaringFileOf($pageName);
        $class = $file->nodesOf(Class_::class)[0];

        if ($address->value instanceof String_) {
            $file->import(Route::class);

            array_unshift($class->attrGroups, self::routeAttribute($file, $address->value, $calls));
        } else {
            $class->stmts = array_values(array_filter($class->stmts, static fn ($statement): bool => ! self::isAddress($statement)));
        }

        $file->markChanged();

        return $pageName;
    }

    /**
     * The attribute that holds the address, the name and the middleware, when it has any.
     *
     * @param  TreeFile  $file
     * @param  String_  $address
     * @param  array<string, list<Arg>>  $calls
     * @return AttributeGroup
     */
    private static function routeAttribute(TreeFile $file, String_ $address, array $calls): AttributeGroup
    {
        $routeName = $calls['name'][0]->value;
        $nameValue = $routeName instanceof String_ ? new String_($routeName->value) : $routeName;

        $arguments = [new Arg(new String_($address->value)), new Arg($nameValue)];

        if (isset($calls['middleware'])) {
            $arguments[] = new Arg(self::middlewareList($file, $calls['middleware'][0]->value));
        }

        return new AttributeGroup([new Attribute(new Name('Route'), $arguments)]);
    }

    /**
     * The middleware as a list, each class of it imported where the page stands.
     */
    private static function middlewareList(TreeFile $file, Expr $middleware): Array_
    {
        $values = $middleware instanceof Array_ ? array_column($middleware->items, 'value') : [$middleware];
        $items = [];

        foreach ($values as $value) {
            if ($value instanceof String_) {
                $items[] = new ArrayItem(new String_($value->value));
            }

            foreach (self::classNamed($value) as $class) {
                $file->import($class);

                $items[] = new ArrayItem(self::classConstant($class));
            }
        }

        return new Array_($items, ['kind' => Array_::KIND_SHORT]);
    }

    /**
     * Whether the statement declares the constant that held the page's address.
     */
    private static function isAddress(object $statement): bool
    {
        return $statement instanceof ClassConst && $statement->consts[0]->name->toString() === self::ADDRESS_CONSTANT;
    }

    /**
     * The file of the class that registers the pages of the routes file's domain, or of the journal itself.
     */
    private static function providerFileOf(CodebaseTree $tree, TreeFile $routes): TreeFile
    {
        $sources = dirname($routes->path, 2).'/src/';

        foreach ($tree->files('implements') as $file) {
            $isDomain = str_starts_with($file->path, $sources) && str_ends_with($file->path, 'Domain.php');

            if ($isDomain && dirname($file->path).'/' === $sources) {
                return $file;
            }
        }

        return $tree->declaringFileOf(CoreClassRegistry::class);
    }

    /**
     * Puts the pages in front of those the class registers already.
     *
     * @param  TreeFile  $file
     * @param  list<string>  $pages
     * @return void
     */
    private static function listPages(TreeFile $file, array $pages): void
    {
        $class = $file->nodesOf(Class_::class)[0];
        $registered = self::registeredPagesOf($class, self::registersOf($file, $class));
        $listed = [];

        foreach ($registered->items as $item) {
            $named = self::classNamed($item->value);
            $isMoved = $named->isDefined() && in_array($named->get(), $pages, true);

            if (! $isMoved) {
                $listed[] = $item;
            }
        }

        $file->importAll($pages);

        $registered->items = [
            ...array_map(static fn (string $page): ArrayItem => new ArrayItem(self::classConstant($page)), $pages),
            ...$listed,
        ];

        $file->markChanged();
    }

    /**
     * The class's Registers, put on a class that had none.
     */
    private static function registersOf(TreeFile $file, Class_ $class): Attribute
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if (CodebaseTree::resolvedNameOf($attribute->name) === Registers::class) {
                    return $attribute;
                }
            }
        }

        $file->import(Registers::class);

        $registers = new Attribute(new Name('Registers', ['resolvedName' => new FullyQualified(Registers::class)]));

        $class->attrGroups[] = new AttributeGroup([$registers]);

        return $registers;
    }

    /**
     * The list of pages the attribute holds, or that of the class's constant it names; an empty one is added where it has
     * none.
     */
    private static function registeredPagesOf(Class_ $class, Attribute $registers): Array_
    {
        $pages = array_find($registers->args, static fn (Arg $argument): bool => $argument->name?->toString() === 'pages');

        if ($pages === null) {
            $pages = new Arg(new Array_([], ['kind' => Array_::KIND_SHORT]), name: new Identifier('pages'));

            $registers->args[] = $pages;
        }

        if ($pages->value instanceof Array_) {
            return $pages->value;
        }

        $constants = array_merge([], ...array_column($class->getConstants(), 'consts'));

        $isListed = static fn (Const_ $constant): bool => $pages->value instanceof ClassConstFetch
            && $pages->value->name instanceof Identifier
            && $constant->name->toString() === $pages->value->name->toString();

        $listed = array_find($constants, $isListed)?->value;

        if ($listed instanceof Array_) {
            return $listed;
        }

        throw new LogicException('The pages of '.$class->name?->toString().' stand in no list.');
    }

    /**
     * The full name of the class a X::class or a X::ROUTE names; none for any other expression.
     *
     * @param  Expr  $expression
     * @return Option<string>
     */
    private static function classNamed(Expr $expression): Option
    {
        if (! $expression instanceof ClassConstFetch || ! $expression->class instanceof Name) {
            return new None();
        }

        $name = CodebaseTree::resolvedNameOf($expression->class);

        return new Some($name);
    }

    /**
     * The class by its short name, as X::class.
     */
    private static function classConstant(string $class): ClassConstFetch
    {
        return new ClassConstFetch(new Name(ClassNameText::shortName($class)), 'class');
    }

    // ----------[ Tests ]----------

    /**
     * The routes of a domain's pages move onto the pages, and its domain lists them.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'A page declares its route, a child screen loses its address, and the domain lists both.',
                        new PageRouteMover(),
                        [
                            'tests/Fixtures/RefactorTools/PageRoutes/routes/web.php',
                            'tests/Fixtures/RefactorTools/PageRoutes/src/ShelvesDomain.php',
                            'tests/Fixtures/RefactorTools/PageRoutes/src/ShelfIndexPage.php',
                            'tests/Fixtures/RefactorTools/PageRoutes/src/ShelfBooksPage.php',
                        ],
                    ),
                ];
            }
        };
    }
}
