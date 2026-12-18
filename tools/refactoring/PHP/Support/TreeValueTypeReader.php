<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\List_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\NullsafePropertyFetch;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\Trait_;
use PHPStan\PhpDocParser\Ast\Type\GenericTypeNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use PHPStan\PhpDocParser\Ast\Type\NullableTypeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\PhpDocParser\Ast\Type\UnionTypeNode;
use Tests\Architecture\Support\DocNameResolver;
use Tests\Architecture\Support\DocumentedProperties;
use Tools\Refactoring\PHP\Support\Bridges\ContainerTypeBridge;
use Tools\Refactoring\PHP\Support\Bridges\DataTypeBridge;
use Tools\Refactoring\PHP\Support\Bridges\EloquentTypeBridge;
use Tools\Refactoring\PHP\Support\Bridges\TypeBridge;

/**
 * The type a value has, told from the whole tree: what the class around it tells, and else the declared return type of
 * a method of another class, called statically or on an object whose type is known, the declared type of a property of
 * such an object, and the type of the one value a local is given.
 */
final class TreeValueTypeReader
{
    /**
     * The types a declaration writes for the class it stands in.
     */
    private const array OWN_CLASS_TYPES = [
        'self',
        'static',
    ];

    /**
     * The methods of an Option or a collection that give back the same kind of values they are called on.
     */
    private const array KEEPING_METHODS = [
        'filter',
        'filterNot',
        'reject',
        'values',
        'sortBy',
        'sortByDesc',
        'unique',
        'reverse',
    ];

    /**
     * The PHP functions that give back some of the values of the array they are handed first, as they were.
     */
    private const array KEEPING_FUNCTIONS = [
        'array_slice',
        'array_filter',
        'array_values',
        'array_reverse',
        'array_unique',
    ];

    /**
     * The methods of an Option or a collection that give back one of the values it holds.
     */
    private const array UNWRAPPING_METHODS = [
        'get',
        'getOrThrow',
        'first',
        'last',
    ];

    /**
     * The PHP functions that give back one of the values of the array they are handed first.
     */
    private const array UNWRAPPING_FUNCTIONS = [
        'end',
        'reset',
        'current',
        'array_pop',
        'array_shift',
    ];

    /**
     * The types PHP has itself, which a doc comment writes without an import.
     */
    private const array PHP_TYPES = [
        'string',
        'int',
        'float',
        'bool',
        'array',
        'mixed',
        'object',
    ];

    /**
     * What each vendor's calls give back.
     *
     * @var list<TypeBridge>
     */
    private readonly array $bridges;

    /**
     * The type worked out for each value, by its object id; none for a value whose type the tree cannot tell.
     *
     * @var array<int, string|null>
     */
    private array $typesByValue = [];

    /**
     * Every assignment of a local in a function, by the local's name, by the function's object id.
     *
     * @var array<int, array<string, list<Assign>>>
     */
    private array $assignments = [];

    /**
     * The type of the values each method's doc comment says it returns, by the method's object id.
     *
     * @var array<int, string|null>
     */
    private array $elements = [];

    /**
     * The name resolver of each file, by the object id of the file's top node.
     *
     * @var array<int, DocNameResolver>
     */
    private array $resolvers = [];

    /**
     * The properties each class's doc block names, by the class's object id.
     *
     * @var array<int, DocumentedProperties>
     */
    private array $documented = [];

    public function __construct(
        private readonly CodebaseTree $tree,
        private readonly TypeFamilyIndex $types,
    ) {
        $this->bridges = [
            new ContainerTypeBridge(),
            new DataTypeBridge(),
            new EloquentTypeBridge(),
        ];
    }

    /**
     * The full class name or PHP type of the value; none when the tree cannot tell it.
     */
    public function typeOf(Expr $value): string|null
    {
        $key = spl_object_id($value);

        if (! array_key_exists($key, $this->typesByValue)) {
            $this->typesByValue[$key] = null;
            $this->typesByValue[$key] = $this->workedOutTypeOf($value);
        }

        return $this->typesByValue[$key];
    }

    /**
     * The full class name or PHP type of the value, worked out from the tree and the bridges.
     */
    private function workedOutTypeOf(Expr $value): string|null
    {
        $class = self::typedClassOf($value);
        $local = $class === null ? null : TreeTypeReader::valueTypeOf($value, $class);
        $isThis = $value instanceof Variable && $value->name === 'this';

        if ($isThis || in_array($local, self::OWN_CLASS_TYPES, true)) {
            return $class?->namespacedName?->toString();
        }

        if ($local !== null || $class === null) {
            return $local;
        }

        foreach ($this->bridges as $bridge) {
            $bridged = $bridge->typeOf($value, $this->types);

            if ($bridged !== null) {
                return $bridged;
            }
        }

        $isUnwrap = ($value instanceof MethodCall || $value instanceof NullsafeMethodCall) && $value->name instanceof Identifier
            && in_array($value->name->toString(), self::UNWRAPPING_METHODS, true);

        if ($isUnwrap) {
            return $this->elementTypeOf($value->var);
        }

        return match (true) {
            $value instanceof StaticCall => $this->staticCallTypeOf($value, $class),
            $value instanceof MethodCall, $value instanceof NullsafeMethodCall => $this->methodCallTypeOf($value),
            $value instanceof PropertyFetch, $value instanceof NullsafePropertyFetch => $this->propertyFetchTypeOf($value),
            $value instanceof Variable => $this->assignedTypeOf($value),
            $value instanceof ArrayDimFetch => $this->elementTypeOf($value->var),
            $value instanceof FuncCall => $this->unwrappedTypeOf($value),
            default => null,
        };
    }

    /**
     * The type of the values a function such as array_slice() keeps of the array it is handed; none for any other
     * function.
     */
    private function keptElementTypeOf(FuncCall $call): string|null
    {
        $isKeeping = $call->name instanceof Name && in_array(
            $call->name->toLowerString(),
            self::KEEPING_FUNCTIONS,
            true,
        );

        $array = $call->getArgs()[0]->value ?? null;

        if (! $isKeeping || ! $array instanceof Expr) {
            return null;
        }

        return $this->elementTypeOf($array);
    }

    /**
     * The type the property's own @var line gives it, none when it has none.
     */
    private static function ownVarTypeOf(Class_|Trait_|Enum_ $class, string $propertyName): TypeNode|null
    {
        $comment = $class->getProperty($propertyName)?->getDocComment()?->getText();

        if ($comment === null) {
            return null;
        }

        return DocumentationComment::propertyTypeOf($comment);
    }

    /**
     * The type of the value a function such as end() gives back from the array it is handed; none for any other
     * function.
     */
    private function unwrappedTypeOf(FuncCall $call): string|null
    {
        $isUnwrapping = $call->name instanceof Name && in_array(
            $call->name->toLowerString(),
            self::UNWRAPPING_FUNCTIONS,
            true,
        );

        $array = $call->getArgs()[0]->value ?? null;

        if (! $isUnwrapping || ! $array instanceof Expr) {
            return null;
        }

        return $this->elementTypeOf($array);
    }

    /**
     * The declared return type of the method a static call names on a class.
     */
    private function staticCallTypeOf(StaticCall $call, Class_|Trait_|Enum_ $class): string|null
    {
        $className = $call->class instanceof Name ? TreeTypeReader::classNameOf($call->class, $class) : null;

        if ($className === null || ! $call->name instanceof Identifier) {
            return null;
        }

        return $this->returnTypeOf($className, $call->name->toString());
    }

    /**
     * The declared return type of the method a call names on an object whose type is known.
     */
    private function methodCallTypeOf(MethodCall|NullsafeMethodCall $call): string|null
    {
        $receiver = $this->typeOf($call->var);

        if ($receiver === null || ! $call->name instanceof Identifier) {
            return null;
        }

        $methodName = $call->name->toString();

        return $this->handedClassOf($receiver, $methodName, $call) ?? $this->returnTypeOf($receiver, $methodName);
    }

    /**
     * The class a call hands as `X::class` to a method that returns an object of the class it is handed, such as
     * `domain(string $domain)` with `@param class-string<T> $domain` and `@return T`; none for any other call.
     */
    private function handedClassOf(
        string $className,
        string $methodName,
        MethodCall|NullsafeMethodCall $call,
    ): string|null {
        foreach ($this->familyWithUsersOf($className) as $declaringName) {
            $method = $this->tree->classDeclaration($declaringName)?->getMethod($methodName);
            $comment = $method?->getDocComment()?->getText();

            if ($method === null || $comment === null) {
                continue;
            }

            $returned = (string) DocumentationComment::returnTypeOf($comment);
            $parameterTypes = DocumentationComment::parameterTypesOf($comment);

            foreach ($method->params as $position => $parameter) {
                $name = $parameter->var instanceof Variable && is_string(
                    $parameter->var->name,
                ) ? $parameter->var->name : null;

                $isHandedClass = $name !== null && ($parameterTypes[$name] ?? null) === "class-string<{$returned}>";
                $handed = $call->getArgs()[$position]->value ?? null;
                $isClassConstant = $handed instanceof ClassConstFetch && $handed->class instanceof Name;

                if ($isHandedClass && $isClassConstant) {
                    return CodebaseTree::resolvedNameOf($handed->class);
                }
            }

            return null;
        }

        return null;
    }

    /**
     * The declared type of the property a fetch reads on an object whose type is known.
     */
    private function propertyFetchTypeOf(PropertyFetch|NullsafePropertyFetch $fetch): string|null
    {
        $receiver = $this->typeOf($fetch->var);

        if ($receiver === null || ! $fetch->name instanceof Identifier) {
            return null;
        }

        return $this->propertyTypeOf($receiver, $fetch->name->toString());
    }

    /**
     * The type of the one value every assignment of the local before the read gives it, in the function around it.
     */
    private function assignedTypeOf(Variable $variable): string|null
    {
        $loop = self::loopAround($variable);

        if ($loop !== null) {
            return $this->elementTypeOf($loop->expr);
        }

        $types = [];

        foreach ($this->assignmentsOf($variable) as $assignment) {
            $types[] = $assignment->var instanceof Variable
                ? $this->documentedTypeOf($assignment, $variable) ?? $this->typeOf($assignment->expr)
                : $this->elementTypeOf($assignment->expr);
        }

        $distinct = array_values(array_unique($types));

        if (count($distinct) === 1) {
            return $distinct[0];
        }

        return null;
    }

    /**
     * The loop around the read that gives the variable its values, none when no loop does.
     */
    private static function loopAround(Variable $variable): Foreach_|null
    {
        $node = $variable->getAttribute('parent');

        while ($node instanceof Node && ! $node instanceof FunctionLike) {
            $loop = self::loopGiving($node, $variable);

            if ($loop !== null) {
                return $loop;
            }

            $node = $node->getAttribute('parent');
        }

        return null;
    }

    /**
     * The declared return type of the method of the class, or of the nearest ancestor that declares it; self and static
     * stand for the class.
     */
    private function returnTypeOf(string $className, string $methodName): string|null
    {
        return $this->returnedTypeOf($className, $methodName, $this->declaredReturnOf(...));
    }

    /**
     * The class the @var line of the assignment's statement gives the variable, none when it has no such line.
     */
    private function documentedTypeOf(Assign $assignment, Variable $variable): string|null
    {
        $statement = $assignment->getAttribute('parent');
        $comment = $statement instanceof Expression ? $statement->getDocComment()?->getText() : null;

        $type = $comment === null || ! is_string($variable->name) ? null : DocumentationComment::varTypeOf(
            $comment,
            $variable->name,
        );

        if ($type instanceof IdentifierTypeNode) {
            return $this->resolverAt($assignment)->fullNameOf($type->name);
        }

        return null;
    }

    /**
     * The name resolver of the file the node stands in, made once per file.
     */
    private function resolverAt(Node $node): DocNameResolver
    {
        $top = $node;

        while ($top->getAttribute('parent') instanceof Node) {
            $top = $top->getAttribute('parent');
        }

        return $this->resolvers[spl_object_id($top)] ??= DocNameResolver::of([$top]);
    }

    /**
     * The loop the node is, when it gives the variable its values, none for any other node.
     */
    private static function loopGiving(Node $node, Variable $variable): Foreach_|null
    {
        $isValue = $node instanceof Foreach_ && $node->valueVar instanceof Variable && $node->valueVar->name === $variable->name;

        if ($isValue) {
            return $node;
        }

        return null;
    }

    /**
     * The type of each value a loop over the value gives: what the doc comment of the method that makes it says it
     * holds, through the calls that keep the values, such as filter().
     */
    private function elementTypeOf(Expr $iterated): string|null
    {
        if ($iterated instanceof Variable) {
            return $this->assignedElementTypeOf($iterated);
        }

        if ($iterated instanceof FuncCall) {
            return $this->keptElementTypeOf($iterated);
        }

        foreach ($this->bridges as $bridge) {
            $bridged = $bridge->elementTypeOf($iterated, $this->types);

            if ($bridged !== null) {
                return $bridged;
            }
        }

        $isRead = ($iterated instanceof PropertyFetch || $iterated instanceof NullsafePropertyFetch) && $iterated->name instanceof Identifier;
        $readClass = $isRead ? $this->typeOf($iterated->var) : null;

        if ($readClass !== null) {
            return $this->propertyElementTypeOf($readClass, $iterated->name->toString());
        }

        $isCall = $iterated instanceof MethodCall || $iterated instanceof NullsafeMethodCall || $iterated instanceof StaticCall;
        $name = $isCall && $iterated->name instanceof Identifier ? $iterated->name->toString() : null;

        if ($name === null) {
            return null;
        }

        if (! $iterated instanceof StaticCall && in_array($name, self::KEEPING_METHODS, true)) {
            return $this->elementTypeOf($iterated->var);
        }

        $class = $iterated instanceof StaticCall ? $this->staticClassOf($iterated) : $this->typeOf($iterated->var);

        if ($class === null) {
            return null;
        }

        return $this->returnedTypeOf($class, $name, $this->documentedElementOf(...));
    }

    /**
     * The type of the values the local holds, when every assignment of it before the read gives values of one type.
     */
    private function assignedElementTypeOf(Variable $variable): string|null
    {
        $types = [];

        foreach ($this->assignmentsOf($variable) as $assignment) {
            $types[] = $assignment->var instanceof Variable ? $this->elementTypeOf($assignment->expr) : null;
        }

        $distinct = array_values(array_unique($types));

        if (count($distinct) === 1) {
            return $distinct[0];
        }

        return null;
    }

    /**
     * Every assignment of the local before the read, in the function around it.
     *
     * @param  Variable  $variable
     * @return list<Assign>
     */
    private function assignmentsOf(Variable $variable): array
    {
        $function = $variable->getAttribute('parent');

        while ($function !== null && ! self::isOwnScope($function, $variable)) {
            $function = $function->getAttribute('parent');
        }

        $byName = $function === null ? [] : $this->assignmentsIn($function);
        $named = is_string($variable->name) ? $byName[$variable->name] ?? [] : [];

        return array_values(array_filter($named, self::isBefore(?, $variable)));
    }

    /**
     * Whether the node is the function whose locals the variable reads: any function but an arrow function, which reads
     * the locals of the function around it, unless it takes the variable as a parameter.
     */
    private static function isOwnScope(Node $node, Variable $variable): bool
    {
        if (! $node instanceof FunctionLike) {
            return false;
        }

        if (! $node instanceof Expr\ArrowFunction) {
            return true;
        }

        foreach ($node->getParams() as $parameter) {
            if ($parameter->var instanceof Variable && $parameter->var->name === $variable->name) {
                return true;
            }
        }

        return false;
    }

    /**
     * Every assignment of a local in the function, by the local's name, read once per function.
     *
     * @param  FunctionLike  $function
     * @return array<string, list<Assign>>
     */
    private function assignmentsIn(FunctionLike $function): array
    {
        $key = spl_object_id($function);

        if (isset($this->assignments[$key])) {
            return $this->assignments[$key];
        }

        $byName = [];

        /** @var list<Assign> $assignments */
        $assignments = TreeFile::findIn($function->getStmts() ?? [], self::assignsLocal(...));

        foreach ($assignments as $assignment) {
            foreach (self::localNamesOf($assignment) as $name) {
                $byName[$name][] = $assignment;
            }
        }

        return $this->assignments[$key] = $byName;
    }

    /**
     * Whether the node gives a local of a plain name a value.
     */
    private static function assignsLocal(Node $node): bool
    {
        return $node instanceof Assign && self::localNamesOf($node) !== [];
    }

    /**
     * The locals the assignment sets: its one variable, or each variable a list of them takes from an array.
     *
     * @param  Assign  $assignment
     * @return list<string>
     */
    private static function localNamesOf(Assign $assignment): array
    {
        $target = $assignment->var;

        if ($target instanceof Variable) {
            if (is_string($target->name)) {
                return [
                    $target->name,
                ];
            }

            return [];
        }

        if (! $target instanceof Array_ && ! $target instanceof List_) {
            return [];
        }

        $names = [];

        foreach ($target->items as $item) {
            if ($item?->value instanceof Variable && is_string($item->value->name)) {
                $names[] = $item->value->name;
            }
        }

        return $names;
    }

    /**
     * Whether the assignment comes before the read.
     */
    private static function isBefore(Assign $assignment, Variable $read): bool
    {
        return $assignment->getEndFilePos() < $read->getStartFilePos();
    }

    /**
     * The class a static call names, from the class it is written in.
     */
    private function staticClassOf(StaticCall $call): string|null
    {
        $class = self::typedClassOf($call);

        if ($class !== null && $call->class instanceof Name) {
            return TreeTypeReader::classNameOf($call->class, $class);
        }

        return null;
    }

    /**
     * What the method of the class, or of the nearest ancestor that declares it, returns as the reader reads it; self
     * and static stand for the class.
     *
     * @param  string  $className
     * @param  string  $methodName
     * @param  \Closure(ClassMethod, Class_|Trait_|Enum_): (string|null)  $read
     * @return string|null
     */
    private function returnedTypeOf(string $className, string $methodName, \Closure $read): string|null
    {
        $isValueMaker = $methodName === DataTypeBridge::VALUE_MAKER && DataTypeBridge::isValueClass(
            $className,
            $this->types,
        );

        if ($isValueMaker) {
            return $className;
        }

        foreach ($this->familyOf($className) as $declaringName) {
            $declaration = $this->tree->classDeclaration($declaringName);
            $method = $declaration?->getMethod($methodName);
            $isTyped = $declaration instanceof Class_ || $declaration instanceof Trait_ || $declaration instanceof Enum_;

            if ($method !== null && $isTyped) {
                $type = $read($method, $declaration);
                $isSelf = in_array($type, self::OWN_CLASS_TYPES, true);

                if ($isSelf) {
                    return $className;
                }

                return $type;
            }
        }

        return null;
    }

    /**
     * The return type the method declares.
     */
    private static function declaredReturnOf(ClassMethod $method, Class_|Trait_|Enum_ $class): string|null
    {
        return TreeTypeReader::declaredTypeOf($method->returnType, $class);
    }

    /**
     * The type of the values the method's doc comment says it returns, the last type a generic @return holds, such as
     * RunOrigin for Option<RunOrigin> or list<RunOrigin>.
     */
    private function documentedElementOf(ClassMethod $method, Class_|Trait_|Enum_ $class): string|null
    {
        $key = spl_object_id($method);

        if (array_key_exists($key, $this->elements)) {
            return $this->elements[$key];
        }

        $comment = $method->getDocComment()?->getText();
        $type = $comment === null ? null : DocumentationComment::returnTypeOf($comment);
        $element = $type instanceof GenericTypeNode ? $type->genericTypes[array_key_last($type->genericTypes)] : null;

        $isClass = $element instanceof IdentifierTypeNode && ! in_array(
            strtolower($element->name),
            self::PHP_TYPES,
            true,
        );

        return $this->elements[$key] = match (true) {
            $isClass => $this->resolverAt($class)->fullNameOf($element->name),
            $element instanceof IdentifierTypeNode => strtolower($element->name),
            default => null,
        };
    }

    /**
     * The type of the values the property of the class holds, the last type its doc block's generic gives, such as
     * ProjectStorage for Collection<int, ProjectStorage>; read from the class or the nearest ancestor that documents it.
     */
    private function propertyElementTypeOf(string $className, string $propertyName): string|null
    {
        foreach ($this->familyOf($className) as $declaringName) {
            $declaration = $this->tree->classDeclaration($declaringName);
            $isTyped = $declaration instanceof Class_ || $declaration instanceof Trait_ || $declaration instanceof Enum_;

            if (! $isTyped) {
                continue;
            }

            $this->documented[spl_object_id($declaration)] ??= DocumentedProperties::of($declaration);

            $type = $this->documented[spl_object_id($declaration)]->types[$propertyName] ?? self::ownVarTypeOf(
                $declaration,
                $propertyName,
            );

            $element = $type instanceof GenericTypeNode ? $type->genericTypes[array_key_last(
                $type->genericTypes,
            )] : null;

            $isClass = $element instanceof IdentifierTypeNode && ! in_array(
                strtolower($element->name),
                self::PHP_TYPES,
                true,
            );

            if ($isClass) {
                return $this->resolverAt($declaration)->fullNameOf($element->name);
            }
        }

        return null;
    }

    /**
     * The declared type of the property of the class, or of the nearest ancestor that declares it: a declared property
     * or a promoted constructor parameter.
     */
    private function propertyTypeOf(string $className, string $propertyName): string|null
    {
        foreach ($this->familyOf($className) as $declaringName) {
            $declaration = $this->tree->classDeclaration($declaringName);
            $isTyped = $declaration instanceof Class_ || $declaration instanceof Trait_ || $declaration instanceof Enum_;

            $type = $isTyped ? self::declaredPropertyTypeOf(
                $declaration,
                $propertyName,
            ) ?? $this->documentedPropertyTypeOf($declaration, $propertyName) : null;

            if ($type !== null) {
                return $type;
            }
        }

        return null;
    }

    /**
     * The one class the class's doc block gives the property, such as a model's relation, which may also be null.
     */
    private function documentedPropertyTypeOf(Class_|Trait_|Enum_ $class, string $propertyName): string|null
    {
        $this->documented[spl_object_id($class)] ??= DocumentedProperties::of($class);

        $type = $this->documented[spl_object_id($class)]->types[$propertyName] ?? null;

        $named = match (true) {
            $type instanceof NullableTypeNode => [$type->type],
            $type instanceof UnionTypeNode => array_values(array_filter($type->types, self::isNamedType(...))),
            default => [$type],
        };

        $isOneClass = count($named) === 1 && $named[0] instanceof IdentifierTypeNode && ! in_array(
            strtolower($named[0]->name),
            self::PHP_TYPES,
            true,
        );

        if ($isOneClass) {
            return $this->resolverAt($class)->fullNameOf($named[0]->name);
        }

        return null;
    }

    /**
     * Whether the doc type names something other than null.
     */
    private static function isNamedType(TypeNode $type): bool
    {
        return ! $type instanceof IdentifierTypeNode || strtolower($type->name) !== 'null';
    }

    /**
     * The declared type of a property the class itself declares or promotes, none when it has no such property.
     */
    private static function declaredPropertyTypeOf(Class_|Trait_|Enum_ $class, string $propertyName): string|null
    {
        foreach ($class->getProperties() as $property) {
            foreach ($property->props as $item) {
                if ($item->name->toString() === $propertyName) {
                    return TreeTypeReader::declaredTypeOf($property->type, $class);
                }
            }
        }

        foreach ($class->getMethod('__construct')->params ?? [] as $parameter) {
            $isPromoted = $parameter->isPromoted() && $parameter->var instanceof Variable && $parameter->var->name === $propertyName;

            if ($isPromoted) {
                return TreeTypeReader::declaredTypeOf($parameter->type, $class);
            }
        }

        return null;
    }

    /**
     * The class and every class it stands below, nearest first.
     *
     * @param  string  $className
     * @return list<string>
     */
    private function familyOf(string $className): array
    {
        return [
            $className,
            ...$this->types->ancestorsOf($className),
        ];
    }

    /**
     * The class and every type above it, and for a trait also the classes that use it with every type above them.
     *
     * @param  string  $className
     * @return list<string>
     */
    private function familyWithUsersOf(string $className): array
    {
        $family = $this->familyOf($className);

        foreach ($this->types->usersOf($className) as $user) {
            array_push($family, ...$this->familyWithUsersOf($user));
        }

        return array_values(array_unique($family));
    }

    /**
     * The class, trait or enum the node is written in, none outside one.
     */
    private static function typedClassOf(Node $node): Class_|Trait_|Enum_|null
    {
        $class = TreeMethod::classOf($node);

        if ($class instanceof Class_ || $class instanceof Trait_ || $class instanceof Enum_) {
            return $class;
        }

        return null;
    }
}
