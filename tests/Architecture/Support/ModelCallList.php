<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Reflection\Reflector;
use Illuminate\Database\Eloquent\Model;
use PhpParser\Node;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;

/**
 * The model and role of a static model call.
 */
final class ModelCallList
{
    /**
     * The constructors.
     */
    private const array CONSTRUCTORS = [
        'create',
        'forceCreate',
        'firstOrCreate',
        'updateOrCreate',
        'createQuietly',
    ];

    /**
     * The constructor prefixes.
     */
    private const array CONSTRUCTOR_PREFIXES = [
        'create',
        'make',
        'new',
        'from',
        'open',
        'register',
        'record',
    ];

    /**
     * The read prefixes.
     */
    private const array READ_PREFIXES = [
        'find',
        'first',
        'where',
        'query',
        'locked',
        'for',
        'of',
        'read',
        'one',
        'by',
        'select',
        'get',
        'count',
        'exists',
        'all',
    ];

    /**
     * @param  StaticCall  $call
     * @return class-string<Model>|null
     */
    public static function modelOf(StaticCall $call): string|null
    {
        if (! $call->class instanceof Name || ! $call->name instanceof Identifier || $call->isFirstClassCallable()) {
            return null;
        }

        $class = self::classOf($call, $call->class);

        if ($class !== null && Reflector::isStrictSubtype($class, Model::class)) {
            return $class;
        }

        return null;
    }

    /**
     * @param  Node  $node
     * @param  Name  $name
     * @return string|null
     */
    public static function classOf(Node $node, Name $name): string|null
    {
        if (! $name->isSpecialClassName()) {
            return $name->toString();
        }

        $parent = $node->getAttribute('parent');

        while ($parent instanceof Node && ! $parent instanceof Class_) {
            $parent = $parent->getAttribute('parent');
        }

        if (! $parent instanceof Class_) {
            return null;
        }

        $class = $name->toLowerString() === 'parent' ? $parent->extends : $parent->namespacedName;

        return $class?->toString();
    }

    /**
     * @param  StaticCall  $call
     * @return bool
     */
    public static function isConstructor(StaticCall $call): bool
    {
        $model = self::modelOf($call);

        if ($model === null || ! $call->name instanceof Identifier) {
            return false;
        }

        $name = $call->name->toString();

        if (in_array($name, self::CONSTRUCTORS, true)) {
            return true;
        }

        return self::startsWith($name, self::CONSTRUCTOR_PREFIXES) && self::returnsInstance($model, $name);
    }

    /**
     * @param  StaticCall  $call
     * @return bool
     */
    public static function isNamedConstructor(StaticCall $call): bool
    {
        if (self::isConstructor($call)) {
            return true;
        }

        if (! $call->class instanceof Name || ! $call->name instanceof Identifier || $call->isFirstClassCallable()) {
            return false;
        }

        $name = $call->name->toString();
        $class = self::classOf($call, $call->class);

        return $class !== null && Reflector::exists($class)
            && self::startsWith($name, [...self::CONSTRUCTOR_PREFIXES, 'of'])
            && self::returnsInstance($class, $name);
    }

    /**
     * @param  StaticCall  $call
     * @return bool
     */
    public static function isRead(StaticCall $call): bool
    {
        return self::modelOf($call) !== null
            && $call->name instanceof Identifier
            && ! self::isConstructor($call)
            && self::startsWith($call->name->toString(), self::READ_PREFIXES);
    }

    /**
     * @param  class-string  $class
     * @param  string  $method
     * @return bool
     */
    private static function returnsInstance(string $class, string $method): bool
    {
        $type = Reflector::of($class);

        if (! $type->hasMethod($method)) {
            return false;
        }

        foreach ($type->method($method)->returnType() as $returned) {
            $name = $returned->name();

            if (in_array($name, ['self', 'static'], true) || Reflector::matchesType($name, $class)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  string  $name
     * @param  list<string>  $prefixes
     * @return bool
     */
    private static function startsWith(string $name, array $prefixes): bool
    {
        return array_any($prefixes, static fn (string $prefix) => str_starts_with($name, $prefix));
    }
}
