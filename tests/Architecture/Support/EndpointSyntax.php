<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Options\Option;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Property;
use Tests\Support\ScanCache\NodeIndex;
use Tools\Refactoring\PHP\Support\CodebaseTree;

/**
 * Reads endpoint declarations from the supplied syntax tree.
 */
final class EndpointSyntax
{
    private const array VERBS = ['get', 'post', 'put', 'patch', 'delete', 'options', 'any', 'match', 'fallback'];

    /**
     * The attribute written on this class or property.
     *
     * @return Option<Attribute>
     */
    public static function attribute(Class_|Property $holder, string $name): Option
    {
        return Option::fromValue(array_first(self::attributes($holder, $name)));
    }

    /**
     * The occurrences of an attribute on the class or property.
     *
     * @return list<Attribute>
     */
    public static function attributes(Class_|Property $holder, string $name): array
    {
        $attributes = array_merge([], ...array_column($holder->attrGroups, 'attrs'));
        $matches = array_filter(
            $attributes,
            static fn (Attribute $attribute): bool => CodebaseTree::resolvedNameOf($attribute->name) === $name,
        );

        return array_values($matches);
    }

    /**
     * The value of a positional or named argument as written.
     *
     * @param  list<Arg>  $arguments
     * @return Option<Expr>
     */
    public static function argument(array $arguments, int $position, string $name): Option
    {
        $named = array_find($arguments, static fn (Arg $argument): bool => $argument->name?->toString() === $name);
        $positional = $arguments[$position] ?? null;

        return Option::fromValue($named->value ?? ($positional?->name === null ? ($positional->value ?? null) : null));
    }

    /**
     * The class named by a class constant expression.
     *
     * @return Option<string>
     */
    public static function className(Expr $expression): Option
    {
        if ($expression instanceof ClassConstFetch && $expression->class instanceof Name
            && $expression->name instanceof Identifier && $expression->name->toLowerString() === 'class') {
            return Option::fromValue(CodebaseTree::resolvedNameOf($expression->class));
        }

        return Option::fromValue(null);
    }

    /**
     * The first segment of the actual route, including the root and fallback families.
     */
    public static function family(string $path): string
    {
        return explode('/', ltrim($path, '/'))[0] ?: 'home';
    }

    /**
     * The short name of the request shared by the route family.
     */
    public static function baseName(string $family): string
    {
        return match ($family) {
            'credentials' => 'CredentialServiceRequest',
            'files' => 'UploadRequest',
            'images' => 'ToolkitImageRequest',
            'records' => 'RecordRouteRequest',
            'setup' => 'SetupStepRequest',
            'setups' => 'SetupProgressRequest',
            'uploads' => 'TextFileRequest',
            default => Str::studly(Str::singular($family)).'Request',
        };
    }

    /**
     * The controller endpoints in a route file, including those declared inside groups.
     *
     * @param  list<Node>  $nodes
     * @return list<array{class: string, method: string, path: string, name: string, line: int, verb: string}>
     */
    public static function controllers(array $nodes): array
    {
        $routes = [];

        foreach (NodeIndex::findInstanceOf($nodes, StaticCall::class) as $call) {
            if (! self::isRouteCall($call)) {
                continue;
            }

            foreach (self::controller($call) as $route) {
                foreach (self::verbsOf($call, $route['verb']) as $verb) {
                    $routes[] = [...$route, 'verb' => $verb];
                }
            }
        }

        return $routes;
    }

    /**
     * The distinct HTTP methods stated by the declaration.
     *
     * @return list<string>
     */
    private static function verbsOf(StaticCall $call, string $verb): array
    {
        if ($verb === 'any') {
            return ['get', 'post', 'put', 'patch', 'delete', 'options'];
        }

        $argument = $call->getArgs()[0]->value ?? null;

        if ($verb !== 'match' || ! $argument instanceof Array_) {
            return [$verb];
        }

        $verbs = [];

        foreach ($argument->items as $item) {
            if ($item->value instanceof String_) {
                $verbs[] = strtolower($item->value->value);
            }
        }

        return array_values(array_unique($verbs));
    }

    /**
     * Whether the call registers a route with a controller action argument.
     */
    private static function isRouteCall(StaticCall $call): bool
    {
        return $call->class instanceof Name && CodebaseTree::resolvedNameOf($call->class) === Route::class
            && $call->name instanceof Identifier
            && in_array($call->name->toLowerString(), self::VERBS, true);
    }

    /**
     * One controller and method, with the path and route name used to place its request.
     *
     * @return Option<array{class: string, method: string, path: string, name: string, line: int, verb: string}>
     */
    private static function controller(StaticCall $call): Option
    {
        $verb = $call->name instanceof Identifier ? $call->name->toLowerString() : '';
        $arguments = $call->getArgs();
        $offset = $verb === 'match' ? 1 : 0;
        $fallback = $verb === 'fallback';
        $uri = $fallback ? new String_('/fallback') : ($arguments[$offset]->value ?? null);
        $action = $arguments[$fallback ? 0 : $offset + 1]->value ?? null;
        $target = $action instanceof Array_ ? ($action->items[0]->value ?? null) : $action;
        $method = $action instanceof Array_ ? ($action->items[1]->value ?? null) : new String_('__invoke');

        if (! $target instanceof Expr || ! $uri instanceof String_ || ! $method instanceof String_) {
            return Option::fromValue(null);
        }

        return self::className($target)->map(static fn (string $class): array => [
            'class' => $class,
            'method' => $method->value,
            'path' => self::prefixedPath($call, $uri->value),
            'name' => self::routeName($call),
            'line' => $call->getStartLine(),
            'verb' => $verb,
        ]);
    }

    /**
     * The literal name attached to the route. An unnamed route is named after its action for class naming.
     */
    private static function routeName(StaticCall $call): string
    {
        $node = $call->getAttribute('parent');

        while ($node instanceof MethodCall) {
            $name = $node->getArgs()[0]->value ?? null;

            if ($node->name instanceof Identifier && $node->name->toString() === 'name' && $name instanceof String_) {
                return $name->value;
            }

            $node = $node->getAttribute('parent');
        }

        return '';
    }

    /**
     * The route's address including each enclosing group's prefix.
     */
    private static function prefixedPath(StaticCall $call, string $path): string
    {
        $node = $call->getAttribute('parent');

        while ($node instanceof Node) {
            if ($node instanceof MethodCall && self::hasName($node, 'group')) {
                $path = self::groupPrefix($node).'/'.ltrim($path, '/');
            }

            $node = $node->getAttribute('parent');
        }

        return '/'.trim($path, '/');
    }

    /**
     * The prefix applied to a group, or an empty string when the group leaves its paths alone.
     */
    private static function groupPrefix(MethodCall $group): string
    {
        $call = $group->var;

        while ($call instanceof MethodCall || $call instanceof StaticCall) {
            $prefix = $call->getArgs()[0]->value ?? null;

            if (self::hasName($call, 'prefix') && $prefix instanceof String_) {
                return trim($prefix->value, '/');
            }

            $call = $call instanceof MethodCall ? $call->var : null;
        }

        return '';
    }

    /**
     * Whether the call uses the given method name.
     */
    private static function hasName(MethodCall|StaticCall $call, string $name): bool
    {
        return $call->name instanceof Identifier && $call->name->toString() === $name;
    }
}
