<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Support\Reflection\Reflector;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Property;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * What a file's classes say about resolvers, for the resolver shape rules to judge: each typed value, each call on
 * one, each option read that throws at once, each static and scope call, each model a class or a class or interface above it declares scopes for and each method. Which class is a model
 * resolver is decided where the rules are judged.
 *
 * @phpstan-type TypedValue array{fact: 'typed', class: string, line: int, method: string, name: string, place: string, types: list<string>, resolvesAs: string, documentedType: string, attributes: list<string>}
 * @phpstan-type CallOnValue array{fact: 'call', class: string, line: int, method: string, name: string, called: string, arguments: int, isLowercased: bool}
 * @phpstan-type StaticCallOn array{fact: 'static', class: string, line: int, target: string, called: string, isLowercased: bool}
 * @phpstan-type ThrownRead array{fact: 'thrown', class: string, line: int, method: string, name: string}
 * @phpstan-type ScopeCall array{fact: 'scope', class: string, line: int, called: string}
 * @phpstan-type ClassScope array{fact: 'classScope', class: string, line: int, model: string}
 * @phpstan-type DeclaredMethod array{fact: 'method', class: string, line: int, name: string, isPublic: bool, isStatic: bool, parameters: list<array{name: string, types: list<string>}>}
 *
 * @implements FileScan<TypedValue|CallOnValue|ThrownRead|StaticCallOn|ScopeCall|ClassScope|DeclaredMethod>
 */
final readonly class ResolverShapeScan implements FileScan
{
    private const array SCOPE_CALLS = ['withScope', 'withoutScope'];

    private const array LOWERCASING = ['strtolower', 'mb_strtolower'];

    private const array READS = ['resolve', 'resolveOrThrow', 'exists'];

    public function key(): string
    {
        return 'resolver-shapes-7';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $facts = [];

        foreach (new NodeFinder()->findInstanceOf($file->statements, Class_::class) as $class) {
            array_push($facts, ...$this->factsOf($class));
        }

        return $facts;
    }

    /**
     * @return list<TypedValue|CallOnValue|ThrownRead|StaticCallOn|ScopeCall|ClassScope|DeclaredMethod>
     */
    private function factsOf(Class_ $class): array
    {
        $name = $class->namespacedName?->toString() ?? '';
        $facts = [];

        foreach ([...self::scopedModelsOf($class), ...self::inheritedScopedModelsOf($name)] as $model) {
            $facts[] = ['fact' => 'classScope', 'class' => $name, 'line' => $class->getStartLine(), 'model' => $model];
        }

        foreach ($class->getProperties() as $property) {
            array_push($facts, ...$this->propertyFacts($name, $property));
        }

        foreach ($class->getMethods() as $method) {
            $facts[] = $this->declared($name, $method);
            array_push($facts, ...$this->parameterFacts($name, $method));
            array_push($facts, ...$this->callFacts($name, $method));
        }

        return $facts;
    }

    /**
     * The models the classes and interfaces above a class declare scopes for, read from the loaded classes.
     *
     * @return list<string>
     */
    private static function inheritedScopedModelsOf(string $name): array
    {
        if (! Reflector::exists($name)) {
            return [];
        }

        $class = Reflector::of($name);
        $above = [...$class->interfaces(), ...array_slice($class->lineage(), 1)];
        $models = [];

        foreach ($above as $ancestor) {
            foreach ($ancestor->attributes(Scoped::class)->entries() as $entry) {
                array_push($models, ...(array) $entry->arguments()[0]);
            }
        }

        return $models;
    }

    /**
     * The models a class declares scopes for with #[Scoped(Model::class, [...])].
     *
     * @return list<string>
     */
    private static function scopedModelsOf(Class_ $class): array
    {
        $models = [];

        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->toString() === Scoped::class) {
                    array_push($models, ...self::classesNamedBy($attribute->args[0]->value ?? null));
                }
            }
        }

        return $models;
    }

    /**
     * The classes an attribute's first argument names: one, or each of a list.
     *
     * @return list<string>
     */
    private static function classesNamedBy(Expr|null $argument): array
    {
        $named = $argument instanceof Array_ ? array_column($argument->items, 'value') : [$argument];
        $classes = [];

        foreach ($named as $value) {
            if ($value instanceof ClassConstFetch && $value->class instanceof Name) {
                $classes[] = $value->class->toString();
            }
        }

        return $classes;
    }

    /**
     * @return list<TypedValue>
     */
    private function propertyFacts(string $class, Property $property): array
    {
        $facts = [];

        foreach ($property->props as $item) {
            $facts[] = self::typed($class, '', $item->name->toString(), 'property', $property->type, $property->attrGroups, $property->getStartLine(), self::varTypeIn($property));
        }

        return $facts;
    }

    /**
     * @return list<TypedValue>
     */
    private function parameterFacts(string $class, ClassMethod $method): array
    {
        $facts = [];
        $methodName = $method->name->toString();

        foreach ($method->params as $parameter) {
            $position = $parameter->flags !== 0 ? 'promoted' : 'parameter';
            $name = self::parameterName($parameter);
            $documentedType = self::parameterTypeIn($method, $name);
            $facts[] = self::typed($class, $methodName, $name, $position, $parameter->type, $parameter->attrGroups, $parameter->getStartLine(), $documentedType);
        }

        return $facts;
    }

    /**
     * @return list<CallOnValue|ThrownRead|StaticCallOn|ScopeCall>
     */
    private function callFacts(string $class, ClassMethod $method): array
    {
        $facts = [];
        $methodName = $method->name->toString();

        foreach (new NodeFinder()->find($method->stmts ?? [], self::isNamedCall(...)) as $call) {
            /** @var MethodCall|NullsafeMethodCall|StaticCall $call */
            $called = self::identifierOf($call->name);

            if (in_array($called, self::SCOPE_CALLS, true)) {
                $facts[] = ['fact' => 'scope', 'class' => $class, 'line' => $call->getStartLine(), 'called' => $called];
            }

            if ($call instanceof StaticCall) {
                if ($call->class instanceof Name) {
                    $facts[] = ['fact' => 'static', 'class' => $class, 'line' => $call->getStartLine(), 'target' => $call->class->toString(), 'called' => $called, 'isLowercased' => self::isLowercased($call->getArgs())];
                }

                continue;
            }

            $root = self::rootValueOf($call);

            if ($root !== '' && self::isThrownRead($call)) {
                $facts[] = ['fact' => 'thrown', 'class' => $class, 'line' => $call->getStartLine(), 'method' => $methodName, 'name' => $root];
            }

            if ($root !== '' && ! self::isOnAReadResult($call)) {
                $facts[] = ['fact' => 'call', 'class' => $class, 'line' => $call->getStartLine(), 'method' => $methodName, 'name' => $root, 'called' => $called, 'arguments' => count($call->getArgs()), 'isLowercased' => self::isLowercased($call->getArgs())];
            }
        }

        return $facts;
    }

    /**
     * @return DeclaredMethod
     */
    private function declared(string $class, ClassMethod $method): array
    {
        $parameters = [];

        foreach ($method->params as $parameter) {
            $parameters[] = ['name' => self::parameterName($parameter), 'types' => self::typeNames($parameter->type)];
        }

        return ['fact' => 'method', 'class' => $class, 'line' => $method->getStartLine(), 'name' => $method->name->toString(), 'isPublic' => $method->isPublic(), 'isStatic' => $method->isStatic(), 'parameters' => $parameters];
    }

    /**
     * @param  array<Node\AttributeGroup>  $groups
     * @return TypedValue
     */
    private static function typed(string $class, string $method, string $name, string $position, Node|null $type, array $groups, int $line, string $documentedType): array
    {
        return ['fact' => 'typed', 'class' => $class, 'line' => $line, 'method' => $method, 'name' => $name, 'place' => $position, 'types' => self::typeNames($type), 'resolvesAs' => self::delegateIn($groups), 'documentedType' => $documentedType, 'attributes' => self::attributeNames($groups)];
    }

    /**
     * The delegate class a #[Resolve] names among the attributes, or nothing.
     *
     * @param  array<Node\AttributeGroup>  $groups
     */
    private static function delegateIn(array $groups): string
    {
        $bound = '';

        foreach ($groups as $group) {
            foreach ($group->attrs as $attribute) {
                $bound = self::delegateOfAttribute($attribute) ?: $bound;
            }
        }

        return $bound;
    }

    /**
     * The delegate an attribute of the Resolve family names: #[Resolve] by its constant, a short form such as
     * #[Optional] or #[Many] by its own; nothing for any other attribute.
     */
    public static function delegateOfAttribute(Attribute $attribute): string
    {
        $name = $attribute->name->toString();

        if ($name === Resolve::class) {
            return self::delegateOf($attribute);
        }

        return is_subclass_of($name, Resolve::class) ? new $name()->delegate : '';
    }

    /**
     * The delegate class a #[Resolve] attribute names; nothing when it names no constant.
     */
    public static function delegateOf(Attribute $attribute): string
    {
        $first = $attribute->args[0]->value ?? null;

        if (! $first instanceof ClassConstFetch || ! $first->class instanceof Name) {
            return '';
        }

        return self::delegateNamedBy($first->class->toString(), self::identifierOf($first->name));
    }

    /**
     * The delegate class a constant names: the class itself for X::class, or what a constant such as
     * ModelResolver::ONE holds.
     */
    private static function delegateNamedBy(string $class, string $constant): string
    {
        if ($constant === 'class') {
            return $class;
        }

        $name = $class.'::'.$constant;

        return defined($name) && is_string(constant($name)) ? constant($name) : '';
    }

    /**
     * The type a method's doc comment gives its parameter, with single spaces, or nothing.
     */
    private static function parameterTypeIn(ClassMethod $method, string $name): string
    {
        $comment = $method->getDocComment()?->getText() ?? '';
        $pattern = '/@param\s+(.+?)\s+\$'.preg_quote($name, '/').'(?:\s|$)/m';

        return preg_match($pattern, $comment, $match) === 1 ? self::singleSpaced($match[1]) : '';
    }

    /**
     * The type a property's doc comment gives it, with single spaces, or nothing.
     */
    private static function varTypeIn(Property $property): string
    {
        $comment = $property->getDocComment()?->getText() ?? '';

        return preg_match('/@var\s+(.+?)\s*(?:\*\/|$)/m', $comment, $match) === 1 ? self::singleSpaced($match[1]) : '';
    }

    private static function singleSpaced(string $type): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $type));
    }

    /**
     * @return list<string>
     */
    private static function typeNames(Node|null $type): array
    {
        if ($type === null) {
            return [];
        }

        $names = array_map(self::nameOf(...), new NodeFinder()->findInstanceOf([$type], Name::class));

        return array_values(array_unique($names));
    }

    /**
     * @param  array<Node\AttributeGroup>  $groups
     * @return list<string>
     */
    private static function attributeNames(array $groups): array
    {
        $names = [];

        foreach ($groups as $group) {
            array_push($names, ...array_map(self::attributeName(...), $group->attrs));
        }

        return $names;
    }

    private static function attributeName(Attribute $attribute): string
    {
        return $attribute->name->toString();
    }

    private static function nameOf(Name $name): string
    {
        return $name->toString();
    }

    private static function parameterName(Param $parameter): string
    {
        return $parameter->var instanceof Variable && is_string($parameter->var->name) ? $parameter->var->name : '';
    }

    private static function isNamedCall(Node $node): bool
    {
        $isCall = $node instanceof MethodCall || $node instanceof NullsafeMethodCall || $node instanceof StaticCall;

        return $isCall && $node->name instanceof Identifier && ! $node->isFirstClassCallable();
    }

    private static function identifierOf(Node $name): string
    {
        return $name instanceof Identifier ? $name->toString() : '';
    }

    /**
     * The value a call chain starts from: this.name for a property of the class, the name for a local value, or nothing.
     */
    private static function rootValueOf(Expr $call): string
    {
        $value = $call;

        while ($value instanceof MethodCall || $value instanceof NullsafeMethodCall) {
            $value = $value->var;
        }

        if ($value instanceof PropertyFetch && $value->var instanceof Variable && $value->var->name === 'this' && $value->name instanceof Identifier) {
            return 'this.'.$value->name->toString();
        }

        return $value instanceof Variable && is_string($value->name) && $value->name !== 'this' ? $value->name : '';
    }

    /**
     * Whether a call is made on what a read gave, such as the getOrElse() in resolve()->getOrElse(): no call on a
     * resolver any more.
     */
    private static function isOnAReadResult(MethodCall|NullsafeMethodCall $call): bool
    {
        $value = $call->var;

        while ($value instanceof MethodCall || $value instanceof NullsafeMethodCall) {
            if (in_array(self::identifierOf($value->name), self::READS, true)) {
                return true;
            }

            $value = $value->var;
        }

        return false;
    }

    /**
     * Whether a call is getOrThrow() made straight on resolve(): an option read that throws at once.
     */
    private static function isThrownRead(MethodCall|NullsafeMethodCall $call): bool
    {
        $read = $call->var;
        $isRead = $read instanceof MethodCall && self::identifierOf($read->name) === 'resolve';

        return $isRead && self::identifierOf($call->name) === 'getOrThrow';
    }

    /**
     * Whether an argument lowers its value's case before the read, such as strtolower($id) or Str::lower($id).
     *
     * @param  array<Arg>  $arguments
     */
    private static function isLowercased(array $arguments): bool
    {
        return new NodeFinder()->findFirst($arguments, self::isLowercasing(...)) !== null;
    }

    private static function isLowercasing(Node $node): bool
    {
        if ($node instanceof FuncCall && $node->name instanceof Name) {
            return in_array(strtolower($node->name->toString()), self::LOWERCASING, true);
        }

        return $node instanceof StaticCall && $node->class instanceof Name && str_ends_with($node->class->toString(), 'Str')
            && $node->name instanceof Identifier && $node->name->toString() === 'lower';
    }
}
