<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\UnionType;
use PHPStan\PhpDocParser\Ast\Type\ArrayShapeNode;
use PHPStan\PhpDocParser\Ast\Type\ArrayTypeNode;
use PHPStan\PhpDocParser\Ast\Type\GenericTypeNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use PHPStan\PhpDocParser\Ast\Type\NullableTypeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\PhpDocParser\Ast\Type\UnionTypeNode;
use Tests\Architecture\Support\DocumentedPropertyReader;

/**
 * Whether an argument is known to be of the type a builder's setter takes, for a list, an array and a text: the two
 * kinds of value ::from() accepts more loosely than a setter does.
 */
final readonly class SetterFit
{
    private const array LISTS = ['list', 'non-empty-list'];

    private const array ARRAYS = ['list', 'non-empty-list', 'array', 'non-empty-array'];

    private const array TEXTS = ['string', 'non-empty-string', 'non-falsy-string', 'literal-string', 'class-string'];

    public function __construct(
        private CodebaseTree $tree,
        private TypeFamilyIndex $families,
        private TreeValueTypeReader $valueTypes,
    ) {}

    /**
     * Whether the setter of the constructor value takes the argument.
     */
    public function fits(Class_ $class, string $name, Param $parameter, Expr $argument): bool
    {
        $declared = self::parameterTypeNodeOf($class->getMethod('__construct'), $name);
        $members = $declared === null ? [] : self::membersOf($declared);
        $native = self::nativeNamesOf($parameter->type);

        $takesText = in_array('string', $native, true) || array_any($members, self::isText(...));

        if ($takesText && self::wrapsTranslation($argument)) {
            return false;
        }

        $takesList = array_any($members, self::isList(...));
        $takesArray = $takesList || in_array('array', $native, true) || array_any($members, self::isArray(...));

        if (! $takesArray) {
            return true;
        }

        $takesNull = in_array('null', $native, true) || array_any($members, self::isNull(...));
        $isOption = in_array('Option', $native, true);

        return $this->isKnownArray($argument, $takesList, $takesNull, $isOption);
    }

    /**
     * Whether the argument is an array literal, or a value whose list or array type the tree states.
     */
    private function isKnownArray(Expr $argument, bool $needsList, bool $takesNull, bool $isOption): bool
    {
        if ($argument instanceof Array_) {
            return true;
        }

        if ($argument instanceof ConstFetch) {
            return $takesNull && $argument->name->toLowerString() === 'null';
        }

        if ($argument instanceof Ternary) {
            return $this->isKnownArray($argument->if ?? $argument->cond, $needsList, $takesNull, $isOption)
                && $this->isKnownArray($argument->else, $needsList, $takesNull, $isOption);
        }

        if ($isOption && $argument instanceof New_ && $argument->class instanceof Name) {
            return $this->isKnownOption($argument, $needsList);
        }

        if ($argument instanceof FuncCall && $argument->name instanceof Name && $argument->name->toLowerString() === 'array_values') {
            return true;
        }

        $type = $this->statedTypeOf($argument);

        if ($type === null) {
            return false;
        }

        $members = self::membersOf($type, $isOption);
        $values = array_filter($members, static fn (TypeNode $member): bool => ! self::isNull($member));

        if ($values === [] || (count($values) < count($members) && ! $takesNull)) {
            return false;
        }

        return array_all($values, $needsList ? self::isList(...) : self::isArray(...));
    }

    /**
     * Whether the argument is a new None, or a new Some of a known array.
     */
    private function isKnownOption(New_ $argument, bool $needsList): bool
    {
        $class = CodebaseTree::resolvedNameOf($argument->class);

        if ($class === None::class) {
            return true;
        }

        $held = $argument->getArgs()[0]->value ?? null;

        return $class === Some::class && $held !== null && $this->isKnownArray($held, $needsList, false, false);
    }

    /**
     * The type a doc comment states for the value: of a property, of what a method returns, or of a parameter.
     */
    private function statedTypeOf(Expr $value): TypeNode|null
    {
        if ($value instanceof PropertyFetch && $value->name instanceof Identifier) {
            return $this->statedPropertyTypeOf($this->valueTypes->typeOf($value->var), $value->name->toString());
        }

        if ($value instanceof MethodCall && $value->name instanceof Identifier) {
            return $this->statedReturnTypeOf($this->valueTypes->typeOf($value->var), $value->name->toString());
        }

        if ($value instanceof StaticCall && $value->name instanceof Identifier && $value->class instanceof Name) {
            $class = CodebaseTree::resolvedNameOf($value->class);
            $isOwn = in_array(strtolower($class), ['self', 'static'], true);
            $owner = $isOwn ? TreeMethod::classOf($value)?->namespacedName?->toString() : $class;

            return $this->statedReturnTypeOf($owner, $value->name->toString());
        }

        if ($value instanceof Variable) {
            return self::statedParameterTypeOf($value);
        }

        return null;
    }

    /**
     * The type the doc comment of the nearest class that declares the property gives it.
     */
    private function statedPropertyTypeOf(string|null $className, string $property): TypeNode|null
    {
        foreach ($this->declarationsOf($className) as $class) {
            $tagged = DocumentedPropertyReader::of($class)->types[$property] ?? null;
            $declared = $class->getProperty($property);

            if ($declared !== null) {
                $comment = $declared->getDocComment()?->getText();

                if ($comment === null) {
                    return $tagged;
                }

                return DocumentationComment::propertyTypeOf($comment) ?? $tagged;
            }

            $constructor = $class->getMethod('__construct');

            foreach ($constructor->params ?? [] as $parameter) {
                if ($parameter->isPromoted() && $parameter->var instanceof Variable && $parameter->var->name === $property) {
                    $comment = $parameter->getDocComment()?->getText();
                    $own = $comment === null ? null : DocumentationComment::propertyTypeOf($comment);

                    return $own ?? self::parameterTypeNodeOf($constructor, $property) ?? $tagged;
                }
            }

            if ($tagged !== null) {
                return $tagged;
            }
        }

        return null;
    }

    /**
     * The @return type of the nearest class that declares the method.
     */
    private function statedReturnTypeOf(string|null $className, string $method): TypeNode|null
    {
        foreach ($this->declarationsOf($className) as $class) {
            $declared = $class->getMethod($method);

            if ($declared !== null) {
                $comment = $declared->getDocComment()?->getText();

                if ($comment === null) {
                    return null;
                }

                return DocumentationComment::returnTypeOf($comment);
            }
        }

        return null;
    }

    /**
     * The declarations the tree has of the class and of those above it, nearest first.
     *
     * @return list<ClassLike>
     */
    private function declarationsOf(string|null $className): array
    {
        if ($className === null) {
            return [];
        }

        $names = [$className, ...$this->families->ancestorsOf($className)];

        return array_values(array_filter(array_map($this->tree->classDeclaration(...), $names)));
    }

    /**
     * The @param type of the variable, when it is a parameter of the method around it that nothing assigns anew.
     */
    private static function statedParameterTypeOf(Variable $variable): TypeNode|null
    {
        $scope = $variable->getAttribute('parent');

        while ($scope instanceof Node && ! $scope instanceof Node\FunctionLike) {
            $scope = $scope->getAttribute('parent');
        }

        if (! $scope instanceof ClassMethod || ! is_string($variable->name)) {
            return null;
        }

        $name = $variable->name;
        $isParameter = array_any($scope->params, static fn (Param $parameter): bool => TreeTypeReader::isVariableNamed($parameter->var, $name));
        $isRebound = TreeFile::findIn($scope->stmts ?? [], static fn (Node $node): bool => TreeTypeReader::bindsVariable($node, $name)
            || ($node instanceof Expr\Assign && TreeTypeReader::isVariableNamed($node->var, $name))) !== [];

        if (! $isParameter || $isRebound) {
            return null;
        }

        return self::parameterTypeNodeOf($scope, $name);
    }

    /**
     * The type the method's @param line gives the parameter.
     */
    private static function parameterTypeNodeOf(ClassMethod|null $method, string $name): TypeNode|null
    {
        $comment = $method?->getDocComment()?->getText();

        if ($comment === null) {
            return null;
        }

        return DocumentationComment::parameterTypeNodeOf($comment, $name);
    }

    /**
     * The types a union or a nullable type joins, and with the Option opened also those an Option holds.
     *
     * @return list<TypeNode>
     */
    private static function membersOf(TypeNode $type, bool $opensOption = true): array
    {
        if ($type instanceof NullableTypeNode) {
            return [...self::membersOf($type->type, $opensOption), new IdentifierTypeNode('null')];
        }

        if ($type instanceof UnionTypeNode) {
            return array_merge(...array_map(static fn (TypeNode $joined): array => self::membersOf($joined, $opensOption), array_values($type->types)));
        }

        if ($opensOption && $type instanceof GenericTypeNode && class_basename($type->type->name) === class_basename(Option::class)) {
            return self::membersOf($type->genericTypes[0], $opensOption);
        }

        return [$type];
    }

    /**
     * The names of the native type: null for a nullable one, and the short name of a class.
     *
     * @return list<string>
     */
    private static function nativeNamesOf(Node|null $type): array
    {
        return match (true) {
            $type instanceof NullableType => [...self::nativeNamesOf($type->type), 'null'],
            $type instanceof UnionType => array_merge(...array_map(self::nativeNamesOf(...), $type->types)),
            $type instanceof Name => [$type->getLast()],
            $type instanceof Identifier => [$type->toLowerString()],
            default => [],
        };
    }

    /**
     * Whether the argument holds __() inside another expression.
     */
    private static function wrapsTranslation(Expr $argument): bool
    {
        return ! self::isTranslation($argument) && TreeFile::findIn($argument, self::isTranslation(...)) !== [];
    }

    /**
     * Whether the node is a call of __().
     */
    private static function isTranslation(Node $node): bool
    {
        return $node instanceof FuncCall && $node->name instanceof Name && $node->name->getLast() === '__';
    }

    /**
     * Whether the type is null.
     */
    private static function isNull(TypeNode $type): bool
    {
        return $type instanceof IdentifierTypeNode && strtolower($type->name) === 'null';
    }

    /**
     * Whether the type is a text.
     */
    private static function isText(TypeNode $type): bool
    {
        $named = $type instanceof GenericTypeNode ? $type->type : $type;

        return $named instanceof IdentifierTypeNode && in_array($named->name, self::TEXTS, true);
    }

    /**
     * Whether the type is a list.
     */
    private static function isList(TypeNode $type): bool
    {
        return $type instanceof GenericTypeNode && in_array($type->type->name, self::LISTS, true);
    }

    /**
     * Whether the type is an array of any shape, a list included.
     */
    private static function isArray(TypeNode $type): bool
    {
        if ($type instanceof ArrayTypeNode || $type instanceof ArrayShapeNode) {
            return true;
        }

        $named = $type instanceof GenericTypeNode ? $type->type : $type;

        return $named instanceof IdentifierTypeNode && in_array($named->name, self::ARRAYS, true);
    }
}
