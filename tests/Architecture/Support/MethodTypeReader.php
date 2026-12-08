<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Support\Reflection\Reflector;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Resolve;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use PhpOption\Option;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionUnionType;

/**
 * The class of what an expression in one method holds, as far as the code and the declared types show: through
 * $this, parameters, assignments, foreach, properties, resolvers, relations and the return types of what is called.
 * A list or an option of a class is that class with [] after it; a value whose class cannot be told is null.
 */
final class MethodTypeReader
{
    /**
     * The calls that take one value out of a list or an option.
     */
    private const array UNWRAPS = [
        'get', 'getOrElse', 'getOrCall', 'getOrThrow', 'first', 'firstOrFail', 'firstOr', 'sole', 'last', 'find', 'findOrFail',
    ];

    /**
     * The functions that give back the list they are handed.
     */
    private const array LIST_FUNCTIONS = ['array_values', 'array_filter', 'array_reverse', 'array_slice', 'array_unique'];

    /**
     * The calls that give back a list or an option of the same class.
     */
    private const array KEEPS = ['filter', 'filterNot', 'reject', 'where', 'sortBy', 'values', 'unique', 'orElse', 'option', 'all'];

    /**
     * The relations that give one record; every other relation gives a list.
     */
    private const array SINGLE_RELATIONS = [BelongsTo::class, HasOne::class, HasOneThrough::class, MorphOne::class];

    /**
     * How deep one expression is followed through assignments before it counts as unknown.
     */
    private const int DEPTH = 12;

    /**
     * Each variable's assignments in the method, in order, as their place in the file and the value or the list a
     * foreach takes its value from.
     *
     * @var array<string, list<array{int, Expr, bool}>>
     */
    private array $assignments = [];

    /**
     * @var array<string, string>
     */
    private array $parameters = [];

    /**
     * The class of each expression already worked out, by the expression's object id.
     *
     * @var array<int, string|null>
     */
    private array $typesByExpression = [];

    /**
     * The answers of the reflection reads, by class and member, shared by every method read.
     *
     * @var array<string, string|null>
     */
    private static array $memberTypes = [];

    /**
     * The use lines of each file read, by file.
     *
     * @var array<string, array<string, string>>
     */
    private static array $importsByFile = [];

    public function __construct(private readonly string $class, Stmt\ClassMethod $method)
    {
        $finder = new NodeFinder();

        foreach ($finder->findInstanceOf([$method], Node\Param::class) as $parameter) {
            $this->addParameter($parameter);
        }

        $this->addDocumentedItems((string) $method->getDocComment()?->getText(), '@param');

        foreach ($finder->find($method->stmts ?? [], self::hasCommentBlock(...)) as $documented) {
            $this->addDocumentedItems((string) $documented->getDocComment()?->getText(), '@var');
        }

        foreach ($finder->findInstanceOf($method->stmts ?? [], Expr\Assign::class) as $assign) {
            $this->addAssignment($assign->var, $assign->expr, false);
        }

        foreach ($finder->findInstanceOf($method->stmts ?? [], Stmt\Foreach_::class) as $loop) {
            $this->addAssignment($loop->valueVar, $loop->expr, true);
        }
    }

    public function typeOf(Expr $expression, int $depth = 0): string|null
    {
        $id = spl_object_id($expression);

        if (array_key_exists($id, $this->typesByExpression)) {
            return $this->typesByExpression[$id];
        }

        if ($depth > self::DEPTH) {
            return null;
        }

        return $this->typesByExpression[$id] = $this->workedOutTypeOf($expression, $depth + 1);
    }

    private function workedOutTypeOf(Expr $expression, int $next): string|null
    {
        return match (true) {
            $expression instanceof Expr\Variable => $this->variableTypeOf($expression, $next),
            $expression instanceof Expr\PropertyFetch,
            $expression instanceof Expr\NullsafePropertyFetch => $this->propertyFetchTypeOf($expression, $next),
            $expression instanceof Expr\MethodCall,
            $expression instanceof Expr\NullsafeMethodCall => $this->methodCallTypeOf($expression, $next),
            $expression instanceof Expr\StaticCall => $this->staticCallTypeOf($expression, $next),
            $expression instanceof Expr\New_ => $this->classNameOf($expression->class),
            $expression instanceof Expr\BinaryOp\Coalesce => $this->typeOf($expression->left, $next),
            $expression instanceof Expr\Ternary => $this->typeOf($expression->else, $next),
            $expression instanceof Expr\Clone_ => $this->typeOf($expression->expr, $next),
            $expression instanceof Expr\FuncCall => $this->functionCallTypeOf($expression, $next),
            default => null,
        };
    }

    /**
     * The class a call is made on, or the name of the class of a static call; null when it cannot be told.
     */
    public function receiverOf(Expr\CallLike $call): string|null
    {
        return match (true) {
            $call instanceof Expr\MethodCall, $call instanceof Expr\NullsafeMethodCall => $this->typeOf($call->var),
            $call instanceof Expr\StaticCall => $this->classNameOf($call->class),
            default => null,
        };
    }

    public static function isList(string $type): bool
    {
        return str_ends_with($type, '[]');
    }

    // ----------[ Internals ]----------

    private function addParameter(Node\Param $parameter): void
    {
        $type = $parameter->type === null ? null : self::declaredClassOf($parameter->type);

        if ($parameter->var instanceof Expr\Variable && is_string($parameter->var->name) && $type !== null) {
            $this->parameters[$parameter->var->name] = $type;
        }
    }

    /**
     * Gives a parameter its documented item where its doc type is a list or an option of a class: Option<X> or
     * Collection<int, X> is X[].
     */
    private function addDocumentedItems(string $comment, string $tag): void
    {
        $file = $this->fileOfClass();
        preg_match_all('/'.$tag.'\s+\??([\\\\\w]+)\s+\$(\w+)/', $comment, $plain, PREG_SET_ORDER);

        foreach ($plain as [, $type, $name]) {
            $class = self::fullNameOf($type, $this->class, $file);

            if ($class !== null && ! isset($this->parameters[$name]) && Reflector::exists($class)) {
                $this->parameters[$name] = $class;
            }
        }

        preg_match_all('/'.$tag.'\s+\??([\\\\\w]+)<([^<>]+)>\s+\$(\w+)/', $comment, $matches, PREG_SET_ORDER);

        foreach ($matches as [, $container, $arguments, $name]) {
            $item = self::itemArgumentOf(array_map(trim(...), explode(',', $arguments)));
            $containerClass = in_array($container, ['list', 'array', 'iterable'], true)
                ? $container
                : (self::fullNameOf($container, $this->class, $file) ?? $container);
            $isItemList = $item !== null && self::isContainer($containerClass);
            $class = $isItemList ? self::fullNameOf($item, $this->class, $file) : null;

            if ($class !== null) {
                $this->parameters[$name] = "{$class}[]";
            }
        }
    }

    private function fileOfClass(): string
    {
        return Reflector::exists($this->class) ? Reflector::of($this->class)->fileName()->getOrElse('') : '';
    }

    private static function hasCommentBlock(Node $node): bool
    {
        return $node instanceof Stmt && $node->getDocComment() !== null;
    }

    private function addAssignment(Expr $variable, Expr $value, bool $isLoop): void
    {
        if ($variable instanceof Expr\Variable && is_string($variable->name)) {
            $this->assignments[$variable->name][] = [$value->getStartFilePos(), $value, $isLoop];
        }
    }

    private static function declaredClassOf(Node $type): string|null
    {
        $types = $type instanceof Node\UnionType ? $type->types : [$type];

        foreach ($types as $member) {
            $member = $member instanceof Node\NullableType ? $member->type : $member;

            if ($member instanceof Node\Name && ! $member->isSpecialClassName()) {
                return $member->toString();
            }
        }

        return null;
    }

    private function variableTypeOf(Expr\Variable $variable, int $depth): string|null
    {
        $name = $variable->name;

        if (! is_string($name)) {
            return null;
        }

        if ($name === 'this') {
            return $this->class;
        }

        $assignment = $this->lastAssignmentBefore($name, $variable->getStartFilePos());

        if ($assignment === null) {
            return $this->parameters[$name] ?? null;
        }

        [, $value, $isLoop] = $assignment;
        $type = $this->typeOf($value, $depth);
        $found = $isLoop && $type !== null && self::isList($type) ? self::itemOf($type) : ($isLoop ? null : $type);

        return $found ?? $this->parameters[$name] ?? null;
    }

    /**
     * @return array{int, Expr, bool}|null
     */
    private function lastAssignmentBefore(string $name, int $position): array|null
    {
        $found = null;

        foreach ($this->assignments[$name] ?? [] as $assignment) {
            if ($assignment[0] < $position) {
                $found = $assignment;
            }
        }

        return $found;
    }

    private function propertyFetchTypeOf(Expr\PropertyFetch|Expr\NullsafePropertyFetch $fetch, int $depth): string|null
    {
        $owner = $this->typeOf($fetch->var, $depth);

        if ($owner === null || self::isList($owner) || ! $fetch->name instanceof Node\Identifier) {
            return null;
        }

        return self::propertyTypeOf($owner, $fetch->name->toString());
    }

    private function methodCallTypeOf(Expr\MethodCall|Expr\NullsafeMethodCall $call, int $depth): string|null
    {
        $receiver = $this->typeOf($call->var, $depth);

        if ($receiver === null || ! $call->name instanceof Node\Identifier) {
            return null;
        }

        $method = $call->name->toString();

        if (self::isList($receiver) && in_array($method, ['map', 'flatMap'], true)) {
            return $this->mappedTypeOf($call, $method === 'flatMap', $depth);
        }

        if (self::isList($receiver)) {
            return match (true) {
                in_array($method, self::UNWRAPS, true) => self::itemOf($receiver),
                in_array($method, self::KEEPS, true) => $receiver,
                default => null,
            };
        }

        if ($method === 'resolve' && Reflector::extendsType($receiver, AbstractResolver::class)) {
            return $this->resolvedTypeOf($receiver, $call->var);
        }

        return self::relationQueryOf($receiver, $method) ?? self::returnTypeOf($receiver, $method);
    }

    /**
     * What a map or flatMap with an arrow function gives: a list of what the function answers.
     */
    private function mappedTypeOf(Expr\MethodCall|Expr\NullsafeMethodCall $call, bool $isFlat, int $depth): string|null
    {
        $function = $call->getArgs()[0]->value ?? null;
        $mapped = $function instanceof Expr\ArrowFunction ? $this->typeOf($function->expr, $depth) : null;

        if ($mapped === null) {
            return null;
        }

        return $isFlat || self::isList($mapped) ? $mapped : "{$mapped}[]";
    }

    /**
     * What a model's relation method gives when it is called: a query of its related records, X[] for HasOne<X, $this>.
     */
    private static function relationQueryOf(string $model, string $method): string|null
    {
        if (! Reflector::matchesType($model, Model::class) || ! method_exists($model, $method)) {
            return null;
        }

        $related = self::relationTypeOf(new ReflectionMethod($model, $method));

        return $related === null || self::isList($related) ? $related : "{$related}[]";
    }

    /**
     * What a list function gives: the list it is handed, for array_values, array_filter and the like.
     */
    private function functionCallTypeOf(Expr\FuncCall $call, int $depth): string|null
    {
        $name = $call->name instanceof Node\Name ? $call->name->toString() : '';
        $first = $call->getArgs()[0]->value ?? null;

        if (! in_array($name, self::LIST_FUNCTIONS, true) || $first === null) {
            return null;
        }

        return $this->typeOf($first, $depth);
    }

    private function staticCallTypeOf(Expr\StaticCall $call, int $depth): string|null
    {
        $class = $this->classNameOf($call->class);

        if ($class === null || ! $call->name instanceof Node\Identifier) {
            return null;
        }

        if ($this->isOptionOfValue($class, $call)) {
            return $this->optionOf($call->getArgs()[0]->value, $depth);
        }

        return self::returnTypeOf($class, $call->name->toString()) ?? $this->templatedClassOf($class, $call);
    }

    /**
     * The class a static call is handed as X::class first, when the method gives back the class it is handed: a
     * class-string<T> parameter and a T return, as ResolverFactory::build does.
     */
    private function templatedClassOf(string $class, Expr\StaticCall $call): string|null
    {
        if (! Reflector::exists($class)) {
            return null;
        }

        $first = $call->getArgs()[0]->value ?? null;
        $name = $call->name instanceof Node\Identifier ? $call->name->toString() : '';
        $isClassArgument = $first instanceof Expr\ClassConstFetch && $first->name instanceof Node\Identifier
            && $first->name->toString() === 'class';

        if (! $isClassArgument || ! Reflector::of($class)->hasMethod($name)) {
            return null;
        }

        $comment = Reflector::of($class)->method($name)->documentationComment()->getOrElse('');
        $template = preg_match('/@return\s+(\w+)\s*$/m', $comment, $match) === 1 ? $match[1] : null;
        $isHandedClass = $template !== null && str_contains($comment, "class-string<{$template}>");

        return $isHandedClass ? $this->classNameOf($first->class) : null;
    }

    /**
     * Whether the call is Option::fromValue($value), an option of its value's class.
     */
    private function isOptionOfValue(string $class, Expr\StaticCall $call): bool
    {
        $isOption = Reflector::matchesType($class, Option::class) && $call->name instanceof Node\Identifier;

        return $isOption && $call->name->toString() === 'fromValue' && $call->getArgs() !== [];
    }

    private function optionOf(Expr $value, int $depth): string|null
    {
        $type = $this->typeOf($value, $depth);

        return $type === null || self::isList($type) ? null : "{$type}[]";
    }

    /**
     * What a resolver's resolve() gives: its model, or a list of it for a property marked optional or for more than
     * one record, and for a resolver built with option, collection or paginator.
     */
    private function resolvedTypeOf(string $resolver, Expr $source): string|null
    {
        $isConcrete = method_exists($resolver, 'modelClass') && ! new ReflectionMethod($resolver, 'modelClass')->isAbstract();
        $model = $isConcrete ? $resolver::modelClass() : null;

        if (! is_string($model)) {
            return null;
        }

        return $this->resolvesMany($source) ? "{$model}[]" : $model;
    }

    private function resolvesMany(Expr $source): bool
    {
        while ($source instanceof Expr\MethodCall && $source->args === []) {
            $source = $source->var;
        }

        $isBuiltForMany = $source instanceof Expr\StaticCall && $source->name instanceof Node\Identifier
            && in_array($source->name->toString(), ['option', 'collection', 'paginator'], true);

        if ($isBuiltForMany) {
            return true;
        }

        $isPropertyOfThis = $source instanceof Expr\PropertyFetch && $source->var instanceof Expr\Variable
            && $source->var->name === 'this' && $source->name instanceof Node\Identifier;

        if (! $isPropertyOfThis || ! class_exists($this->class) || ! property_exists($this->class, $source->name->toString())) {
            return false;
        }

        $property = new \ReflectionProperty($this->class, $source->name->toString());
        $attributes = $property->getAttributes(Resolve::class, \ReflectionAttribute::IS_INSTANCEOF);
        $modes = array_map(self::modeOf(...), $attributes);

        return array_any($modes, static fn (string $mode) => $mode !== Resolve::ONE);
    }

    /**
     * @param  \ReflectionAttribute<Resolve>  $attribute
     */
    private static function modeOf(\ReflectionAttribute $attribute): string
    {
        return $attribute->newInstance()->delegate;
    }

    private function classNameOf(Node $class): string|null
    {
        if (! $class instanceof Node\Name) {
            return null;
        }

        $name = $class->toString();

        return in_array(strtolower($name), ['self', 'static'], true) ? $this->class : $name;
    }

    private static function itemOf(string $list): string
    {
        return substr($list, 0, -2);
    }

    /**
     * The class a property of the class holds: its declared type, the record or records of a relation of that name,
     * or the class a @property line names.
     */
    private static function propertyTypeOf(string $owner, string $name): string|null
    {
        $key = "property:{$owner}::{$name}";

        if (array_key_exists($key, self::$memberTypes)) {
            return self::$memberTypes[$key];
        }

        return self::$memberTypes[$key] = self::readPropertyTypeOf($owner, $name);
    }

    private static function readPropertyTypeOf(string $owner, string $name): string|null
    {
        if (! class_exists($owner) && ! interface_exists($owner)) {
            return null;
        }

        $reflected = new ReflectionClass($owner);

        if ($reflected->hasProperty($name)) {
            $type = $reflected->getProperty($name)->getType();
            $class = $type instanceof ReflectionNamedType && ! $type->isBuiltin() ? $type->getName() : null;

            if ($class !== null) {
                return $class;
            }
        }

        if ($reflected->isSubclassOf(Model::class) && $reflected->hasMethod($name)) {
            $relation = self::relationTypeOf($reflected->getMethod($name));

            if ($relation !== null) {
                return $relation;
            }
        }

        return self::documentedPropertyOf($reflected, $name);
    }

    /**
     * The record or records a relation method gives, read from its @return line.
     */
    private static function relationTypeOf(ReflectionMethod $method): string|null
    {
        $type = $method->getReturnType();
        $relation = $type instanceof ReflectionNamedType ? $type->getName() : null;

        if ($relation === null || ! is_a($relation, Relation::class, true) || is_a($relation, MorphTo::class, true)) {
            return null;
        }

        $related = self::documentedItemOf($method);

        if ($related === null) {
            return null;
        }

        $isSingle = array_any(self::SINGLE_RELATIONS, static fn (string $single) => is_a($relation, $single, true));

        return $isSingle ? $related : "{$related}[]";
    }

    /**
     * @param  ReflectionClass<covariant object>  $class
     */
    private static function documentedPropertyOf(ReflectionClass $class, string $name): string|null
    {
        $comment = (string) $class->getDocComment();
        $pattern = '/@property(?:-read)?\s+\??([\\\\\w]+)(?:\|null)?\s+\$'.preg_quote($name, '/').'\b/';

        if (preg_match($pattern, $comment, $match) !== 1) {
            return null;
        }

        return self::fullNameOf($match[1], $class->getName(), (string) $class->getFileName());
    }

    /**
     * The class the method gives back: its declared class, the class itself for self and static, or the item of the
     * list or option its @return line names.
     */
    private static function returnTypeOf(string $class, string $method): string|null
    {
        $key = "return:{$class}::{$method}";

        if (array_key_exists($key, self::$memberTypes)) {
            return self::$memberTypes[$key];
        }

        return self::$memberTypes[$key] = self::readReturnTypeOf($class, $method);
    }

    private static function readReturnTypeOf(string $class, string $method): string|null
    {
        if (! method_exists($class, $method)) {
            return null;
        }

        $reflected = new ReflectionMethod($class, $method);
        $declared = self::declaredReturnOf($reflected);

        return match (true) {
            $declared === null => null,
            in_array($declared, ['self', 'static', '$this'], true) => $class,
            self::isContainer($declared) => self::containedOf($reflected, $class),
            class_exists($declared) || interface_exists($declared) => $declared,
            default => null,
        };
    }

    private static function declaredReturnOf(ReflectionMethod $method): string|null
    {
        $type = $method->getReturnType();
        $types = $type instanceof ReflectionUnionType ? $type->getTypes() : [$type];

        foreach ($types as $member) {
            if ($member instanceof ReflectionNamedType && $member->getName() !== 'null') {
                return $member->getName();
            }
        }

        return null;
    }

    private static function isContainer(string $type): bool
    {
        return in_array($type, ['array', 'list', 'iterable', 'Generator'], true) || str_starts_with($type, 'PhpOption\\')
            || str_ends_with($type, 'Collection') || str_ends_with($type, 'Paginator');
    }

    private static function containedOf(ReflectionMethod $method, string $receiver): string|null
    {
        $item = self::documentedItemOf($method);

        return match (true) {
            $item === null => null,
            in_array($item, ['self', 'static', '$this'], true) => "{$receiver}[]",
            default => "{$item}[]",
        };
    }

    /**
     * The class inside the generic of the @return line: SessionTurn for HasMany<SessionTurn, $this>, X for Option<X>
     * or Collection<int, X>.
     */
    private static function documentedItemOf(ReflectionMethod $method): string|null
    {
        $comment = (string) $method->getDocComment();

        if (preg_match('/@return\s+[\\\\\w]+<([^<>]+)>/', $comment, $match) !== 1) {
            return null;
        }

        $arguments = array_map(trim(...), explode(',', $match[1]));
        $item = self::itemArgumentOf($arguments);
        $class = $method->getDeclaringClass();

        return $item === null ? null : self::fullNameOf($item, $class->getName(), (string) $method->getFileName());
    }

    /**
     * The generic argument that names the item: the first class, else self or static, else $this; the key of a
     * collection and the $this of a relation are passed over.
     *
     * @param  list<string>  $arguments
     */
    private static function itemArgumentOf(array $arguments): string|null
    {
        $classes = array_filter($arguments, self::isClassName(...));
        $selves = array_intersect($arguments, ['self', 'static', '$this']);
        $found = [...array_values($classes), ...array_values($selves)];

        return $found === [] ? null : ltrim($found[0], '\\\\');
    }

    private static function isClassName(string $argument): bool
    {
        return preg_match('/^\\\\?[A-Z][\\\\\w]*$/', $argument) === 1;
    }

    /**
     * The full class name a short name in a doc comment stands for, through the file's use lines or its namespace.
     */
    private static function fullNameOf(string $short, string $class, string $file): string|null
    {
        if (in_array($short, ['self', 'static', '$this'], true)) {
            return $short;
        }

        if (str_contains($short, '\\')) {
            return ltrim($short, '\\');
        }

        $imports = self::$importsByFile[$file] ??= self::importsOf($file);
        $namespace = substr($class, 0, (int) strrpos($class, '\\'));
        $candidate = $imports[$short] ?? "{$namespace}\\{$short}";

        return class_exists($candidate) || interface_exists($candidate) ? $candidate : null;
    }

    /**
     * @return array<string, string>
     */
    private static function importsOf(string $file): array
    {
        $code = is_file($file) ? (string) file_get_contents($file) : '';
        preg_match_all('/^use ([\\\\\w]+?)(?: as (\w+))?;$/m', $code, $matches, PREG_SET_ORDER);
        $imports = [];

        foreach ($matches as $match) {
            $alias = ($match[2] ?? '') !== '' ? $match[2] : substr((string) strrchr('\\'.$match[1], '\\'), 1);
            $imports[$alias] = $match[1];
        }

        return $imports;
    }
}
