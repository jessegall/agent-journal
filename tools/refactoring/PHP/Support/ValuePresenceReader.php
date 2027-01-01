<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use PHPStan\PhpDocParser\Ast\Type\NullableTypeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\PhpDocParser\Ast\Type\UnionTypeNode;
use Tests\Architecture\Support\DocumentedPropertyReader;
use Tests\Architecture\Support\DocumentNameResolver;

/**
 * Says whether a value compared with an enum's case is always there, may be null, or neither can be told from the
 * declarations of the tree. Only what is declared counts: in doubt it is unsure.
 */
final readonly class ValuePresenceReader
{
    public function __construct(
        private CodebaseTree $tree,
        private TypeFamilyIndex $families,
    ) {}

    /**
     * The type a list holds for what no declaration gives.
     */
    private const string UNKNOWN = '?';

    /**
     * What is known of the value where a case of the enum is compared with it.
     */
    public function presenceOf(Expr $value, string $enum): ValuePresence
    {
        $types = $this->typesOf($value, []);

        return match (true) {
            array_diff($types, [$enum, 'null', self::UNKNOWN]) !== [] => ValuePresence::Unsure,
            in_array('null', $types, true) => ValuePresence::Missing,
            in_array(self::UNKNOWN, $types, true) => ValuePresence::Unsure,
            default => ValuePresence::Present,
        };
    }

    /**
     * The types the value may have: null when it may be null, and the unknown one for what no declaration gives.
     *
     * @param  Expr  $value
     * @param  list<string>  $seen  the locals already being read
     * @return list<string>
     */
    private function typesOf(Expr $value, array $seen): array
    {
        $types = match (true) {
            $value instanceof Expr\ConstFetch && $value->name->toLowerString() === 'null' => ['null'],
            $value instanceof Expr\ClassConstFetch && $value->class instanceof Name,
            $value instanceof Expr\New_ && $value->class instanceof Name => self::namedTypesOf($value->class),
            $value instanceof Expr\Variable && is_string($value->name) => $this->variableTypesOf($value, $value->name, $seen),
            $value instanceof Expr\PropertyFetch, $value instanceof Expr\NullsafePropertyFetch => $this->propertyTypesOf($value, $seen),
            $value instanceof Expr\MethodCall, $value instanceof Expr\NullsafeMethodCall,
            $value instanceof Expr\StaticCall => $this->returnTypesOf($value, $seen),
            $value instanceof Expr\BinaryOp\Coalesce => self::joined(
                array_values(array_diff($this->typesOf($value->left, $seen), ['null'])),
                $this->typesOf($value->right, $seen),
            ),
            $value instanceof Expr\Ternary && $value->if !== null => self::joined(
                $this->typesOf($value->if, $seen),
                $this->typesOf($value->else, $seen),
            ),
            default => [self::UNKNOWN],
        };

        if (self::readsNullsafe($value)) {
            return self::joined($types, ['null']);
        }

        return $types;
    }

    /**
     * The class the written name means, as a list of types.
     *
     * @return list<string>
     */
    private static function namedTypesOf(Name $name): array
    {
        return [CodebaseTree::resolvedNameOf($name)];
    }

    /**
     * Whether the value reads through ?->, which gives null when the object is missing.
     */
    private static function readsNullsafe(Expr $value): bool
    {
        return new NodeFinder()->findFirst($value, static fn (Node $node): bool => $node instanceof Expr\NullsafePropertyFetch
            || $node instanceof Expr\NullsafeMethodCall) !== null;
    }

    /**
     * The types of a variable: the object itself, a parameter's declared type, or all the local is ever given.
     *
     * @param  Expr\Variable  $variable
     * @param  string  $name
     * @param  list<string>  $seen
     * @return list<string>
     */
    private function variableTypesOf(Expr\Variable $variable, string $name, array $seen): array
    {
        if ($name === 'this') {
            return self::classTypesOf($variable);
        }

        if (in_array($name, $seen, true)) {
            return [self::UNKNOWN];
        }

        for ($function = $variable->getAttribute('parent'); $function !== null; $function = $function->getAttribute('parent')) {
            if (! $function instanceof Node\FunctionLike) {
                continue;
            }

            $given = $this->givenTypesIn($function, $name, [...$seen, $name]);

            foreach ($function->getParams() as $parameter) {
                if ($parameter->var instanceof Expr\Variable && $parameter->var->name === $name) {
                    $declared = $parameter->variadic ? [self::UNKNOWN] : $this->declaredTypesOf($parameter->type, $variable);

                    return self::joined($declared, $given);
                }
            }

            $isTakenAlong = $function instanceof Expr\ArrowFunction || ($function instanceof Expr\Closure
                && array_any($function->uses, static fn (Node\ClosureUse $use): bool => $use->var->name === $name));

            if (! $isTakenAlong) {
                if ($given === []) {
                    return [self::UNKNOWN];
                }

                return $given;
            }
        }

        return [self::UNKNOWN];
    }

    /**
     * The types of all the values the function gives the local; a binding the tree cannot type gives the unknown one.
     *
     * @param  Node\FunctionLike  $function
     * @param  string  $name
     * @param  list<string>  $seen
     * @return list<string>
     */
    private function givenTypesIn(Node\FunctionLike $function, string $name, array $seen): array
    {
        $given = [];

        foreach (new NodeFinder()->find($function->getStmts() ?? [], static fn (Node $node): bool => true) as $node) {
            if ($node instanceof Expr\Assign && TreeTypeReader::isVariableNamed($node->var, $name)) {
                $given = self::joined($given, $this->typesOf($node->expr, $seen));
            } elseif (TreeTypeReader::bindsVariable($node, $name)) {
                $given = self::joined($given, [self::UNKNOWN]);
            }
        }

        return $given;
    }

    /**
     * The declared types of a property of an object whose one class is known.
     *
     * @param  Expr\PropertyFetch|Expr\NullsafePropertyFetch  $fetch
     * @param  list<string>  $seen
     * @return list<string>
     */
    private function propertyTypesOf(Expr\PropertyFetch|Expr\NullsafePropertyFetch $fetch, array $seen): array
    {
        $class = self::oneClassOf($this->typesOf($fetch->var, $seen));

        if ($class === null || ! $fetch->name instanceof Identifier) {
            return [self::UNKNOWN];
        }

        foreach ([$class, ...$this->families->ancestorsOf($class)] as $declaring) {
            $declaration = $this->tree->classDeclaration($declaring);
            $types = $declaration === null ? [] : $this->ownPropertyTypesOf($declaration, $fetch->name->toString());

            if ($types !== []) {
                return $types;
            }
        }

        return [self::UNKNOWN];
    }

    /**
     * The types the class itself declares for the property: on the property, its promoted parameter or a @property
     * line; none when the class has no such property.
     *
     * @return list<string>
     */
    private function ownPropertyTypesOf(Stmt\ClassLike $class, string $name): array
    {
        foreach ($class->getProperties() as $property) {
            foreach ($property->props as $item) {
                if ($item->name->toString() === $name) {
                    return $this->declaredTypesOf($property->type, $class);
                }
            }
        }

        foreach ($class->getMethod('__construct')->params ?? [] as $parameter) {
            if ($parameter->isPromoted() && $parameter->var instanceof Expr\Variable && $parameter->var->name === $name) {
                return $this->declaredTypesOf($parameter->type, $class);
            }
        }

        $documented = DocumentedPropertyReader::of($class)->types[$name] ?? null;

        if ($documented === null) {
            return [];
        }

        $names = DocumentNameResolver::of([self::topOf($class)]);

        return self::documentedTypesOf($documented, $names);
    }

    /**
     * The declared return types of a method of an object or class that is known, and the cases an enum makes.
     *
     * @param  Expr\MethodCall|Expr\NullsafeMethodCall|Expr\StaticCall  $call
     * @param  list<string>  $seen
     * @return list<string>
     */
    private function returnTypesOf(Expr\MethodCall|Expr\NullsafeMethodCall|Expr\StaticCall $call, array $seen): array
    {
        $class = $call instanceof Expr\StaticCall
            ? $this->staticClassOf($call)
            : self::oneClassOf($this->typesOf($call->var, $seen));

        if ($class === null || ! $call->name instanceof Identifier) {
            return [self::UNKNOWN];
        }

        $name = $call->name->toString();
        $isEnum = $this->tree->classDeclaration($class) instanceof Stmt\Enum_;

        if ($isEnum && ($name === 'from' || $name === 'tryFrom')) {
            if ($name === 'from') {
                return [$class];
            }

            return [$class, 'null'];
        }

        foreach ([$class, ...$this->families->ancestorsOf($class)] as $declaring) {
            $declaration = $this->tree->classDeclaration($declaring);
            $method = $declaration?->getMethod($name);

            if ($method !== null) {
                return $this->declaredTypesOf($method->returnType, $declaration);
            }
        }

        return [self::UNKNOWN];
    }

    /**
     * The class a static call is made on.
     */
    private function staticClassOf(Expr\StaticCall $call): string|null
    {
        if (! $call->class instanceof Name) {
            return null;
        }

        if (in_array($call->class->toLowerString(), ['self', 'static'], true)) {
            return self::classAround($call)?->namespacedName?->toString();
        }

        return CodebaseTree::resolvedNameOf($call->class);
    }

    /**
     * The types a native declaration writes, self as the class around the node.
     *
     * @return list<string>
     */
    private function declaredTypesOf(Node|null $type, Node $at): array
    {
        if ($type instanceof Node\NullableType) {
            return self::joined($this->declaredTypesOf($type->type, $at), ['null']);
        }

        if ($type instanceof Node\UnionType) {
            return self::joined(...array_map(fn (Node $part): array => $this->declaredTypesOf($part, $at), $type->types));
        }

        if ($type instanceof Identifier) {
            if ($type->toLowerString() === 'mixed') {
                return [self::UNKNOWN];
            }

            return [$type->toLowerString()];
        }

        if (! $type instanceof Name || in_array($type->toLowerString(), ['static', 'parent'], true)) {
            return [self::UNKNOWN];
        }

        if ($type->toLowerString() === 'self') {
            return self::classTypesOf($at);
        }

        return [CodebaseTree::resolvedNameOf($type)];
    }

    /**
     * The class around the node as a list of types, the unknown one for a class without a name.
     *
     * @return list<string>
     */
    private static function classTypesOf(Node $node): array
    {
        return [self::classAround($node)?->namespacedName?->toString() ?? self::UNKNOWN];
    }

    /**
     * The types a doc comment writes: a name, a nullable name or a union of names; the unknown one for any other.
     *
     * @return list<string>
     */
    private static function documentedTypesOf(TypeNode $type, DocumentNameResolver $names): array
    {
        if ($type instanceof NullableTypeNode) {
            return self::joined(self::documentedTypesOf($type->type, $names), ['null']);
        }

        if ($type instanceof UnionTypeNode) {
            return self::joined(...array_map(static fn (TypeNode $part): array => self::documentedTypesOf($part, $names), $type->types));
        }

        if (! $type instanceof IdentifierTypeNode || strtolower($type->name) === 'mixed') {
            return [self::UNKNOWN];
        }

        $isBuiltIn = in_array(strtolower($type->name), ['null', 'string', 'int', 'float', 'bool', 'array', 'object'], true);

        return [$isBuiltIn ? strtolower($type->name) : $names->fullNameOf($type->name)];
    }

    /**
     * The class, trait, interface or enum the node is or stands in.
     */
    private static function classAround(Node $node): Stmt\ClassLike|null
    {
        while ($node !== null && ! $node instanceof Stmt\ClassLike) {
            $node = $node->getAttribute('parent');
        }

        return $node;
    }

    /**
     * The top node of the file the node stands in.
     */
    private static function topOf(Node $node): Node
    {
        while ($node->getAttribute('parent') instanceof Node) {
            $node = $node->getAttribute('parent');
        }

        return $node;
    }

    /**
     * The one class among the types, null left out.
     *
     * @param  list<string>  $types
     */
    private static function oneClassOf(array $types): string|null
    {
        $classes = array_values(array_diff($types, ['null']));

        if (count($classes) === 1 && $classes[0] !== self::UNKNOWN) {
            return $classes[0];
        }

        return null;
    }

    /**
     * All the types of every list, each once.
     *
     * @param  list<string>  ...$lists
     * @return list<string>
     */
    private static function joined(array ...$lists): array
    {
        return array_values(array_unique(array_merge([], ...$lists)));
    }
}
