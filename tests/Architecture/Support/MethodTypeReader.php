<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedMethod;
use App\Engine\Reflection\Reflector;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use Tests\Support\ScanCache\NodeIndex;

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
        'get',
        'getOrElse',
        'getOrCall',
        'getOrThrow',
        'first',
        'firstOrFail',
        'firstOr',
        'sole',
        'last',
        'find',
        'findOrFail',
    ];

    /**
     * The functions that give back the list they are handed.
     */
    private const array LIST_FUNCTIONS = [
        'array_values',
        'array_filter',
        'array_reverse',
        'array_slice',
        'array_unique',
    ];

    /**
     * The calls that give back a list or an option of the same class.
     */
    private const array KEEPS = [
        'filter',
        'filterNot',
        'reject',
        'where',
        'sortBy',
        'values',
        'unique',
        'orElse',
        'option',
        'all',
    ];

    /**
     * The relations that give one record; every other relation gives a list.
     */
    private const array SINGLE_RELATIONS = [
        BelongsTo::class,
        HasOne::class,
        HasOneThrough::class,
        MorphOne::class,
    ];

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
        foreach (NodeIndex::findInstanceOf([$method], Node\Param::class) as $parameter) {
            $this->addParameter($parameter);
        }

        $this->addDocumentedItems((string) $method->getDocComment()?->getText(), '@param');

        foreach (NodeIndex::find($method->stmts ?? [], self::hasCommentBlock(...)) as $documented) {
            $this->addDocumentedItems((string) $documented->getDocComment()?->getText(), '@var');
        }

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], Expr\Assign::class) as $assign) {
            $this->addAssignment($assign->var, $assign->expr, false);
        }

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], Stmt\Foreach_::class) as $loop) {
            $this->addAssignment($loop->valueVar, $loop->expr, true);
        }
    }

    /**
     * @param  Expr  $expression
     * @param  int  $depth
     * @return string|null
     */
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

    /**
     * @param  Expr  $expression
     * @param  int  $next
     * @return string|null
     */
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

    /**
     * @param  string  $type
     * @return bool
     */
    public static function isList(string $type): bool
    {
        return str_ends_with($type, '[]');
    }

    /**
     * @param  Node\Param  $parameter
     * @return void
     */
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

    /**
     * @return string
     */
    private function fileOfClass(): string
    {
        if (Reflector::exists($this->class)) {
            return Reflector::of($this->class)->fileName()->getOrElse('');
        }

        return '';
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function hasCommentBlock(Node $node): bool
    {
        return $node instanceof Stmt && $node->getDocComment() !== null;
    }

    /**
     * @param  Expr  $variable
     * @param  Expr  $value
     * @param  bool  $isLoop
     * @return void
     */
    private function addAssignment(Expr $variable, Expr $value, bool $isLoop): void
    {
        if ($variable instanceof Expr\Variable && is_string($variable->name)) {
            $this->assignments[$variable->name][] = [
                $value->getStartFilePos(),
                $value,
                $isLoop,
            ];
        }
    }

    /**
     * @param  Node  $type
     * @return string|null
     */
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

    /**
     * @param  Expr\Variable  $variable
     * @param  int  $depth
     * @return string|null
     */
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
     * @param  string  $name
     * @param  int  $position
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

    /**
     * @param  Expr\PropertyFetch|Expr\NullsafePropertyFetch  $fetch
     * @param  int  $depth
     * @return string|null
     */
    private function propertyFetchTypeOf(Expr\PropertyFetch|Expr\NullsafePropertyFetch $fetch, int $depth): string|null
    {
        $owner = $this->typeOf($fetch->var, $depth);

        if ($owner === null || self::isList($owner) || ! $fetch->name instanceof Node\Identifier) {
            return null;
        }

        return self::propertyTypeOf($owner, $fetch->name->toString());
    }

    /**
     * @param  Expr\MethodCall|Expr\NullsafeMethodCall  $call
     * @param  int  $depth
     * @return string|null
     */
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

        if ($isFlat || self::isList($mapped)) {
            return $mapped;
        }

        return "{$mapped}[]";
    }

    /**
     * What a model's relation method gives when it is called: a query of its related records, X[] for HasOne<X, $this>.
     */
    private static function relationQueryOf(string $model, string $method): string|null
    {
        $found = Reflector::find($model)->filter(static fn (Reflector $class) => $class->isSubclassOf(Model::class));

        if (! $found->isDefined() || ! $found->get()->hasMethod($method)) {
            return null;
        }

        $related = self::relationTypeOf($found->get()->method($method));

        if ($related === null || self::isList($related)) {
            return $related;
        }

        return "{$related}[]";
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

    /**
     * @param  Expr\StaticCall  $call
     * @param  int  $depth
     * @return string|null
     */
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

        if ($isHandedClass) {
            return $this->classNameOf($first->class);
        }

        return null;
    }

    /**
     * Whether the call is Option::fromValue($value), an option of its value's class.
     */
    private function isOptionOfValue(string $class, Expr\StaticCall $call): bool
    {
        $isOption = Reflector::matchesType($class, Option::class) && $call->name instanceof Node\Identifier;

        return $isOption && $call->name->toString() === 'fromValue' && $call->getArgs() !== [];
    }

    /**
     * @param  Expr  $value
     * @param  int  $depth
     * @return string|null
     */
    private function optionOf(Expr $value, int $depth): string|null
    {
        $type = $this->typeOf($value, $depth);

        if ($type === null || self::isList($type)) {
            return null;
        }

        return "{$type}[]";
    }

    /**
     * @param  Node  $class
     * @return string|null
     */
    private function classNameOf(Node $class): string|null
    {
        if (! $class instanceof Node\Name) {
            return null;
        }

        $name = $class->toString();

        if (in_array(strtolower($name), ['self', 'static'], true)) {
            return $this->class;
        }

        return $name;
    }

    /**
     * @param  string  $list
     * @return string
     */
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

    /**
     * @param  string  $owner
     * @param  string  $name
     * @return string|null
     */
    private static function readPropertyTypeOf(string $owner, string $name): string|null
    {
        if (! Reflector::exists($owner)) {
            return null;
        }

        $reflected = Reflector::of($owner);
        $declared = $reflected->hasProperty($name) ? self::classOfType($reflected->property($name)->type()) : null;

        if ($declared !== null) {
            return $declared;
        }

        if ($reflected->isSubclassOf(Model::class) && $reflected->hasMethod($name)) {
            $relation = self::relationTypeOf($reflected->method($name));

            if ($relation !== null) {
                return $relation;
            }
        }

        return self::documentedPropertyOf($reflected, $name);
    }

    /**
     * The class a declared type names, none for a builtin or no type.
     *
     * @param  Option<DeclaredType>  $type
     * @return string|null
     */
    private static function classOfType(Option $type = new None()): string|null
    {
        return $type->filter(static fn (DeclaredType $found) => $found->namesClass())
            ->map(static fn (DeclaredType $found) => $found->className())
            ->getOrElse(null);
    }

    /**
     * The record or records a relation method gives, read from its @return line.
     */
    private static function relationTypeOf(ReflectedMethod $method): string|null
    {
        $relation = self::classOfType($method->returnType());
        $isRelation = $relation !== null && Reflector::matchesType($relation, Relation::class);

        if (! $isRelation || Reflector::matchesType($relation, MorphTo::class)) {
            return null;
        }

        $related = self::documentedItemOf($method);

        if ($related === null) {
            return null;
        }

        $isSingle = self::matchesAnyType($relation, self::SINGLE_RELATIONS);

        if ($isSingle) {
            return $related;
        }

        return "{$related}[]";
    }

    /**
     * @param  Reflector<object>  $class
     * @param  string  $name
     * @return string|null
     */
    private static function documentedPropertyOf(Reflector $class, string $name): string|null
    {
        $comment = $class->documentationComment()->getOrElse('');
        $pattern = '/@property(?:-read)?\s+\??([\\\\\w]+)(?:\|null)?\s+\$'.preg_quote($name, '/').'\b/';

        if (preg_match($pattern, $comment, $match) !== 1) {
            return null;
        }

        return self::fullNameOf($match[1], $class->name(), $class->fileName()->getOrElse(''));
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

    /**
     * @param  string  $class
     * @param  string  $method
     * @return string|null
     */
    private static function readReturnTypeOf(string $class, string $method): string|null
    {
        if (! Reflector::exists($class) || ! Reflector::of($class)->hasMethod($method)) {
            return null;
        }

        $reflected = Reflector::of($class)->method($method);
        $declared = self::declaredReturnOf($reflected);

        return match (true) {
            $declared === null => null,
            in_array($declared, ['self', 'static', '$this'], true) => $class,
            self::isContainer($declared) => self::containedOf($reflected, $class),
            Reflector::exists($declared) => $declared,
            default => null,
        };
    }

    /**
     * The first name the declared return type holds beside null: the class, or a builtin such as array.
     */
    private static function declaredReturnOf(ReflectedMethod $method): string|null
    {
        $names = $method->returnType()->map(static fn (DeclaredType $type) => $type->names())->getOrElse([]);
        $named = array_values(array_diff($names, ['null']));

        return $named[0] ?? null;
    }

    /**
     * @param  string  $type
     * @return bool
     */
    private static function isContainer(string $type): bool
    {
        return in_array($type, [
            'array',
            'list',
            'iterable',
            'Generator',
        ], true) || str_starts_with($type, 'PhpOption\\') || str_starts_with($type, 'App\\Engine\\Options\\')
            || str_ends_with($type, 'Collection') || str_ends_with($type, 'Paginator');
    }

    /**
     * @param  ReflectedMethod  $method
     * @param  string  $receiver
     * @return string|null
     */
    private static function containedOf(ReflectedMethod $method, string $receiver): string|null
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
    private static function documentedItemOf(ReflectedMethod $method): string|null
    {
        $comment = $method->documentationComment()->getOrElse('');

        if (preg_match('/@return\s+[\\\\\w]+<([^<>]+)>/', $comment, $match) !== 1) {
            return null;
        }

        $arguments = array_map(trim(...), explode(',', $match[1]));
        $item = self::itemArgumentOf($arguments);
        $class = $method->declaringClass()->name();

        if ($item === null) {
            return null;
        }

        return self::fullNameOf($item, $class, $method->fileName()->getOrElse(''));
    }

    /**
     * The generic argument that names the item: the first class, else self or static, else $this; the key of a
     * collection and the $this of a relation are passed over.
     *
     * @param  list<string>  $arguments
     * @return string|null
     */
    private static function itemArgumentOf(array $arguments): string|null
    {
        $classes = array_filter($arguments, self::isClassName(...));
        $selves = array_intersect($arguments, ['self', 'static', '$this']);

        $found = [
            ...array_values($classes),
            ...array_values($selves),
        ];

        if ($found === []) {
            return null;
        }

        return ltrim($found[0], '\\\\');
    }

    /**
     * @param  string  $argument
     * @return bool
     */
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

        if (Reflector::exists($candidate)) {
            return $candidate;
        }

        return null;
    }

    /**
     * @param  string  $file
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

    /**
     * Whether a name names one of the types or one of their subtypes.
     *
     * @param  string  $name
     * @param  list<string>  $types
     * @return bool
     */
    private static function matchesAnyType(string $name, array $types): bool
    {
        foreach ($types as $type) {
            if (Reflector::matchesType($name, $type)) {
                return true;
            }
        }

        return false;
    }
}
