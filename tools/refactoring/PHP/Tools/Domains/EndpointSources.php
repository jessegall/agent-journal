<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Domains;

use App\Engine\Options\Option;
use App\Http\Pages\PageObject;
use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Attributes\ChildCard;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\ParentPage;
use App\Http\Screens\Attributes\Route;
use App\Http\Screens\Attributes\SharedTab;
use App\Http\Screens\CardObject;
use Generator;
use LogicException;
use PhpParser\Node\Attribute;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Support\EndpointSyntax;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Pairs declarations in the refactor tree with their route addresses.
 */
final class EndpointSources
{
    /**
     * @var array<string, array{TreeFile, Class_}>
     */
    private array $classes = [];

    /**
     * @var array<string, true>
     */
    private array $parents = [];

    public function __construct(CodebaseTree $tree)
    {
        $words = ['Request', 'Controller', 'Page', 'Card', 'NotFoundResponder'];

        $root = $tree->root();
        $classes = $tree->nodesOf(Class_::class, $words, within: self::holdsSourceClass($root, ?));

        foreach ($classes as [$file, $class]) {
            if ($class->namespacedName instanceof Name) {
                $this->remember($class->namespacedName->toString(), $file, $class);
            }
        }
    }

    /**
     * Whether the path can hold an application class or a class in a selected fixture.
     */
    private static function holdsSourceClass(string $root, string $path): bool
    {
        if (str_contains($path, '/tests/Fixtures/')) {
            return true;
        }

        return str_starts_with($path, $root.'/app/')
            || (str_starts_with($path, $root.'/domain/') && str_contains($path, '/src/'));
    }

    /**
     * Adds a declaration so later edits use its current ancestry.
     */
    public function remember(string $name, TreeFile $file, Class_ $class): void
    {
        $this->classes[$name] = [$file, $class];

        if ($class->extends instanceof Name) {
            $this->parents[CodebaseTree::resolvedNameOf($class->extends)] = true;
        }
    }

    /**
     * The declaration of a class in the supplied tree.
     *
     * @return Option<array{TreeFile, Class_}>
     */
    public function find(string $class): Option
    {
        return Option::fromValue($this->classes[$class] ?? null);
    }

    /**
     * The named classes and the files that hold them.
     *
     * @return array<string, array{TreeFile, Class_}>
     */
    public function classes(): array
    {
        return $this->classes;
    }

    /**
     * Whether another class inherits the request's behavior.
     */
    public function isBase(string $class): bool
    {
        return isset($this->parents[$class]);
    }

    /**
     * Whether the named class inherits the ancestor's behavior.
     */
    public function extends(string $class, string $ancestor): bool
    {
        foreach ($this->find($class) as [, $declaration]) {
            if ($declaration->extends instanceof Name) {
                $parent = CodebaseTree::resolvedNameOf($declaration->extends);

                return $parent === $ancestor || $this->extends($parent, $ancestor);
            }
        }

        return false;
    }

    /**
     * The form request a page or its nearest layout reads as its request.
     *
     * @return Option<string>
     */
    public function pageRequest(Class_ $page): Option
    {
        $type = $page->getProperty('request')?->type;

        if ($type instanceof Name) {
            return Option::fromValue(CodebaseTree::resolvedNameOf($type));
        }

        foreach (Option::fromValue($page->extends) as $parent) {
            $name = CodebaseTree::resolvedNameOf($parent);

            foreach ($this->find($name) as [, $layout]) {
                return $this->pageRequest($layout);
            }
        }

        return Option::fromValue(null);
    }

    /**
     * Every page and routed controller method in the supplied tree.
     *
     * @return Generator<int, EndpointSource>
     */
    public function endpoints(CodebaseTree $tree): Generator
    {
        foreach ($this->classes as $name => [$file, $class]) {
            $card = $this->extends($name, CardObject::class);

            if ($class->isAbstract() || (! $card && ! $this->extends($name, PageObject::class))) {
                continue;
            }

            foreach ($this->pageRoute($class) as [$path, $route]) {
                yield new EndpointSource($file, $class, $path, $route, card: $card);
            }
        }

        $engine = $tree->root().'/app/';

        $routes = $tree->files(
            'Route::',
            within: static fn (string $path): bool => str_ends_with($path, '/routes/web.php')
                || str_starts_with($path, $engine),
        );

        foreach ($routes as $file) {
            foreach (EndpointSyntax::controllers($file->statements) as $route) {
                foreach ($this->find($route['class']) as [$source, $class]) {
                    yield new EndpointSource(
                        $source,
                        $class,
                        $route['path'],
                        $route['name'],
                        $route['method'],
                        $route['verb'],
                    );
                }
            }
        }
    }

    /**
     * The address and name declared by a page or derived from the page it opens beside.
     *
     * @return Option<array{string, string}>
     */
    private function pageRoute(Class_ $class): Option
    {
        $route = EndpointSyntax::attribute($class, Route::class);

        foreach ($route as $address) {
            return Option::fromValue([$this->text($address, 0, 'path'), $this->text($address, 1, 'name')]);
        }

        $card = EndpointSyntax::attribute($class, ChildCard::class);
        $place = EndpointSyntax::attribute($class, ChildScreen::class)->orElse($card);
        $tab = EndpointSyntax::attribute($class, SharedTab::class);

        if ($place->isEmpty() && $tab->isEmpty()) {
            return Option::fromValue(null);
        }

        $parent = $this->parentPage($class);
        $address = EndpointSyntax::attribute($class, ChildAddress::class)->orElse($place);
        $named = $address->getOrThrow(new LogicException('A shared tab needs a child address.'));
        $path = $this->text($named, 0, 'path', 'key');
        $name = $this->text($named, 1, 'name', 'route');

        return $this->pageRoute($parent)->map(static fn (array $route): array => [$route[0].'/'.$path, $name]);
    }

    /**
     * The page named by the closest parent layout.
     */
    private function parentPage(Class_ $child): Class_
    {
        foreach (Option::fromValue($child->extends) as $name) {
            $parent = CodebaseTree::resolvedNameOf($name);

            foreach ($this->find($parent) as [, $layout]) {
                foreach (EndpointSyntax::attribute($layout, ParentPage::class) as $attribute) {
                    $page = EndpointSyntax::argument($attribute->args, 0, 'page')
                        ->flatMap(EndpointSyntax::className(...))
                        ->flatMap($this->find(...))
                        ->getOrThrow(new LogicException("No parent page on {$parent}."));

                    return $page[1];
                }

                return $this->parentPage($layout);
            }
        }

        throw new LogicException("No parent page for {$child->name}.");
    }

    /**
     * The text supplied to a route attribute.
     */
    private function text(Attribute $attribute, int $position, string $name, string $alternate = ''): string
    {
        $fallback = EndpointSyntax::argument($attribute->args, $position, $alternate);
        $value = EndpointSyntax::argument($attribute->args, $position, $name)->orElse($fallback)
            ->getOrThrow(new LogicException("Missing {$name} on {$attribute->name}."));

        if (! $value instanceof String_) {
            throw new LogicException("Expected literal {$name} on {$attribute->name}.");
        }

        return $value->value;
    }
}
