<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Inertia\Inertia;
use PhpParser\Node;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Support\ScanCache\NodeIndex;

/**
 * The lines where a page's constructor, a middleware's share method or an Inertia::share call reads at once: a query or
 * a resolver call outside any closure runs before optional, deferred or once selection can leave it out.
 */
final readonly class EagerSharedRead
{
    /**
     * The page parent endings.
     */
    private const array PAGE_PARENT_ENDINGS = [
        'Page',
        'Layout',
        'PageObject',
        'Middleware',
    ];

    /**
     * The eager methods.
     */
    private const array EAGER_METHODS = [
        '__construct',
        'share',
    ];

    /**
     * The builder terminals.
     */
    private const array BUILDER_TERMINALS = [
        'get',
        'first',
        'firstOrFail',
        'firstWhere',
        'find',
        'findOrFail',
        'count',
        'exists',
        'doesntExist',
        'pluck',
        'paginate',
        'simplePaginate',
        'cursor',
        'sole',
        'value',
        'sum',
        'max',
        'min',
        'avg',
    ];

    /**
     * The builder starts.
     */
    private const array BUILDER_STARTS = [
        'query',
        'newQuery',
        'where',
        'whereIn',
        'whereKey',
        'with',
        'without',
        'latest',
        'oldest',
        'orderBy',
        'select',
        'has',
        'whereHas',
        'withCount',
        'on',
    ];

    /**
     * The model reads.
     */
    private const array MODEL_READS = [
        'all',
        'find',
        'findOrFail',
        'first',
        'firstOrFail',
        'count',
        'sole',
        'pluck',
        'paginate',
    ];

    /**
     * The not models.
     */
    private const array NOT_MODELS = [
        'Arr',
        'Str',
        'Collection',
        'Cache',
        'Config',
        'Inertia',
        'Session',
        'Carbon',
    ];

    /**
     * The role endings.
     */
    private const array ROLE_ENDINGS = [
        'Resolver',
        'Reader',
    ];

    /**
     * @param  array<Node>  $statements
     * @return list<int>
     */
    public static function linesIn(array $statements): array
    {
        $lines = [];

        foreach (self::scopesIn($statements) as $scope) {
            $reads = NodeIndex::find($scope, self::isRead(...));

            foreach ($reads as $read) {
                if (! self::isInsideClosure($read, $scope)) {
                    $lines[] = $read->getStartLine();
                }
            }
        }

        $lines = array_values(array_unique($lines));

        sort($lines);

        return $lines;
    }

    /**
     * The code that runs when the page or the middleware is built or shares: such methods and Inertia::share calls.
     *
     * @param  array<Node>  $statements
     * @return list<Node>
     */
    public static function scopesIn(array $statements): array
    {
        $scopes = array_filter(
            NodeIndex::findInstanceOf($statements, StaticCall::class),
            self::isInertiaShare(...),
        );

        foreach (NodeIndex::findInstanceOf($statements, Class_::class) as $class) {
            if (self::isPageLike($class)) {
                array_push($scopes, ...self::eagerMethodsOf($class));
            }
        }

        return array_values($scopes);
    }

    /**
     * @param  StaticCall  $call
     * @return bool
     */
    private static function isInertiaShare(StaticCall $call): bool
    {
        return $call->class instanceof Name
            && $call->class->toString() === Inertia::class
            && $call->name instanceof Identifier
            && $call->name->toString() === 'share';
    }

    /**
     * @param  Class_  $class
     * @return bool
     */
    private static function isPageLike(Class_ $class): bool
    {
        $parent = $class->extends?->getLast() ?? '';

        return array_any(self::PAGE_PARENT_ENDINGS, fn (string $ending) => str_ends_with($parent, $ending));
    }

    /**
     * @param  Class_  $class
     * @return list<ClassMethod>
     */
    private static function eagerMethodsOf(Class_ $class): array
    {
        $methods = array_map($class->getMethod(...), self::EAGER_METHODS);

        return array_values(array_filter($methods, fn (ClassMethod|null $method = null) => $method instanceof ClassMethod));
    }

    /**
     * @param  Node  $read
     * @param  Node  $scope
     * @return bool
     */
    private static function isInsideClosure(Node $read, Node $scope): bool
    {
        $node = $read->getAttribute('parent');

        while ($node instanceof Node && $node !== $scope) {
            if ($node instanceof Closure || $node instanceof ArrowFunction) {
                return true;
            }

            $node = $node->getAttribute('parent');
        }

        return false;
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isRead(Node $node): bool
    {
        return match (true) {
            $node instanceof StaticCall => self::isStaticRead($node),
            $node instanceof MethodCall => self::isBuilderTerminal($node) || self::isRoleCall($node),
            default => false,
        };
    }

    /**
     * @param  StaticCall  $call
     * @return bool
     */
    private static function isStaticRead(StaticCall $call): bool
    {
        if (! $call->class instanceof Name || ! $call->name instanceof Identifier) {
            return false;
        }

        if ($call->class->getLast() === 'DB') {
            return true;
        }

        return in_array($call->name->toString(), self::MODEL_READS, true)
            && ! in_array($call->class->getLast(), self::NOT_MODELS, true);
    }

    /**
     * @param  MethodCall  $call
     * @return bool
     */
    private static function isBuilderTerminal(MethodCall $call): bool
    {
        $isTerminal = $call->name instanceof Identifier
            && in_array($call->name->toString(), self::BUILDER_TERMINALS, true);

        if (! $isTerminal) {
            return false;
        }

        $link = $call->var;

        while ($link instanceof MethodCall) {
            if ($link->name instanceof Identifier && in_array($link->name->toString(), ['query', 'newQuery'], true)) {
                return true;
            }

            $link = $link->var;
        }

        return $link instanceof StaticCall && self::startsBuilder($link);
    }

    /**
     * @param  StaticCall  $call
     * @return bool
     */
    private static function startsBuilder(StaticCall $call): bool
    {
        $isBuilderStart = $call->name instanceof Identifier
            && in_array($call->name->toString(), self::BUILDER_STARTS, true);

        return $isBuilderStart || ($call->class instanceof Name && $call->class->getLast() === 'DB');
    }

    /**
     * A call on a resolver or a reader: a property, variable or class whose name ends in one of those roles.
     */
    private static function isRoleCall(MethodCall $call): bool
    {
        $holder = $call->var;

        while ($holder instanceof MethodCall) {
            $holder = $holder->var;
        }

        return match (true) {
            $holder instanceof PropertyFetch => self::hasRole($holder->name),
            $holder instanceof Variable => self::hasRole($holder->name),
            $holder instanceof StaticCall => self::hasRole($holder->class),
            $holder instanceof New_ => self::hasRole($holder->class),
            default => false,
        };
    }

    /**
     * @param  mixed  $name
     * @return bool
     */
    private static function hasRole(mixed $name): bool
    {
        $text = match (true) {
            is_string($name) => $name,
            $name instanceof Identifier => $name->toString(),
            $name instanceof Name => $name->getLast(),
            default => '',
        };

        return array_any(self::ROLE_ENDINGS, fn (string $role) => str_ends_with(ucfirst($text), $role));
    }
}
