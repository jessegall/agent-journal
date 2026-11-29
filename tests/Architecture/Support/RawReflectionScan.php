<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\ComplexType;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\IntersectionType;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt;
use PhpParser\Node\UnionType;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;

/**
 * Native PHP reflection outside the wrapper's own files: a native reflector made, called, typed, extended or asked
 * about, and PHP's functions that ask about a type by its name, each with the wrapper call to use. Inside a wrapper
 * file only a public signature that names a native reflector is found. A receiver's type is read from what the code
 * declares: parameter, property and return types, @return tags, and what a variable was given or iterates.
 *
 * @implements FileScan<array{line: int, message: string}>
 */
final readonly class RawReflectionScan implements FileScan
{
    /**
     * The files that implement the wrapper on native reflection, relative to the project root.
     */
    public const array WRAPPER_FILES = [
        'app/Engine/Enums/AttributeMatch.php',
        'app/Reflection/AttributeEntry.php',
        'app/Reflection/DeclarationAttributes.php',
        'app/Support/DeclaredType.php',
        'app/Reflection/ReflectedEnumCase.php',
        'app/Support/ReflectedMethod.php',
        'app/Support/ReflectedParameter.php',
        'app/Reflection/ReflectedProperty.php',
        'app/Reflection/ReflectionCatalogue.php',
        'app/Reflection/SourceNodeAttributes.php',
        'app/Support/Reflector.php',
    ];

    /**
     * PHP's own reflection classes and interfaces, lowercase.
     */
    private const array NATIVE_REFLECTORS = [
        'reflection', 'reflectionattribute', 'reflectionclass', 'reflectionclassconstant', 'reflectionconstant',
        'reflectionenum', 'reflectionenumbackedcase', 'reflectionenumunitcase', 'reflectionextension',
        'reflectionfiber', 'reflectionfunction', 'reflectionfunctionabstract', 'reflectiongenerator',
        'reflectionintersectiontype', 'reflectionmethod', 'reflectionnamedtype', 'reflectionobject',
        'reflectionparameter', 'reflectionproperty', 'reflectionreference', 'reflectiontype',
        'reflectionuniontype', 'reflectionzendextension', 'reflector',
    ];

    /**
     * Method names only native reflectors answer in this project; on a receiver of no declared type they need one.
     */
    private const array REFLECTION_METHODS = [
        'getattributes', 'getbackingtype', 'getcases', 'getconstructor', 'getdeclaringclass', 'getdoccomment',
        'getinterfacenames', 'getmethods', 'getparentclass', 'getproperties', 'getreturntype', 'gettraitnames',
        'implementsinterface', 'issubclassof', 'newinstanceargs', 'newinstancewithoutconstructor', 'newlazyghost',
        'newlazyproxy',
    ];

    /**
     * What a native reflector's method answers, by lowercase method name; a trailing [] marks a list of them.
     */
    private const array NATIVE_ANSWERS = [
        'getattributes' => 'ReflectionAttribute[]',
        'getproperties' => 'ReflectionProperty[]',
        'getmethods' => 'ReflectionMethod[]',
        'getparameters' => 'ReflectionParameter[]',
        'getconstructor' => 'ReflectionMethod',
        'getmethod' => 'ReflectionMethod',
        'getproperty' => 'ReflectionProperty',
        'getdeclaringclass' => 'ReflectionClass',
        'getparentclass' => 'ReflectionClass',
        'gettype' => 'ReflectionType',
        'getreturntype' => 'ReflectionType',
    ];

    private const array WRAPPER_METHODS = [
        'getattributes' => 'Reflector::attributes(X::class), attribute(X::class) or hasAttribute(X::class)',
        'newinstance' => 'Reflector::attribute(X::class), which builds the attribute',
    ];

    private const array TYPE_FUNCTIONS = [
        'class_exists' => 'Reflector::exists($name) and Reflector::of($name)->isClass()',
        'class_implements' => 'Reflector::of($target)->interfaces()',
        'class_uses' => 'Reflector::of($target)->traits() or ->uses(X::class)',
        'enum_exists' => 'Reflector::exists($name) and Reflector::of($name)->isEnum()',
        'get_parent_class' => 'Reflector::of($target)->parent()',
        'interface_exists' => 'Reflector::exists($name) and Reflector::of($name)->isInterface()',
        'is_a' => 'Reflector::of($target)->is(X::class), or ->isInstance($value)',
        'is_subclass_of' => 'Reflector::of($target)->isSubclassOf(X::class) or ->implements(X::class)',
        'method_exists' => 'Reflector::of($target)->hasMethod($name)',
        'property_exists' => 'Reflector::of($target)->hasProperty($name)',
        'trait_exists' => 'Reflector::exists($name) and Reflector::of($name)->isTrait()',
    ];

    /**
     * How many steps back a receiver's type is followed, so a variable given a call on itself ends the search.
     */
    private const int DEEPEST = 6;

    private const string CONSTRUCTION_HINT = 'Reflector::of($target), or reflect() of the Reflects trait';

    private const string METHOD_HINT = 'the Reflector answer for it; add that answer to the wrapper when it has none';

    /**
     * @param  list<string>  $wrapperFiles  the files allowed to use native reflection, relative to the project root
     */
    public function __construct(private array $wrapperFiles = self::WRAPPER_FILES, private string $root = '') {}

    public function key(): string
    {
        return 'raw-reflection-1-'.md5(implode(',', $this->wrapperFiles));
    }

    public function resultsIn(ParsedFile $file): array
    {
        $relative = ltrim(substr($file->path, strlen($this->root === '' ? base_path() : $this->root)), '/');
        $finder = new NodeFinder();

        if (in_array($relative, $this->wrapperFiles, true)) {
            return $this->publicSignatureFindings($finder->findInstanceOf($file->statements, Stmt\ClassLike::class));
        }

        $found = [];

        foreach ($finder->find($file->statements, self::isJudged(...)) as $node) {
            array_push($found, ...$this->findingsOf($node));
        }

        usort($found, fn (array $one, array $other) => $one['line'] <=> $other['line']);

        return $found;
    }

    /**
     * Whether the node is one of the kinds the check judges.
     */
    private static function isJudged(Node $node): bool
    {
        return $node instanceof Expr\New_ || $node instanceof Expr\StaticCall || $node instanceof Expr\FuncCall
            || $node instanceof Expr\Instanceof_ || $node instanceof Expr\MethodCall
            || $node instanceof Expr\NullsafeMethodCall || $node instanceof Param || $node instanceof Node\FunctionLike
            || $node instanceof Stmt\Property || $node instanceof Stmt\Class_;
    }

    /**
     * @return list<array{line: int, message: string}>
     */
    private function findingsOf(Node $node): array
    {
        return match (true) {
            $node instanceof Expr\New_ => array_map(
                fn (string $name) => self::finding($node, "new {$name}", self::CONSTRUCTION_HINT),
                self::natives($node->class instanceof Name ? [$node->class->toString()] : $this->typesOf($node->class)),
            ),
            $node instanceof Expr\StaticCall && $node->class instanceof Name && $node->name instanceof Identifier => array_map(
                fn (string $name) => self::finding($node, "{$name}::{$node->name->toString()}()", self::CONSTRUCTION_HINT),
                self::natives([$node->class->toString()]),
            ),
            $node instanceof Expr\FuncCall => $this->functionFindings($node),
            $node instanceof Expr\Instanceof_ => $this->instanceofFindings($node),
            $node instanceof Expr\MethodCall, $node instanceof Expr\NullsafeMethodCall => $this->methodFindings($node),
            $node instanceof Param => self::typeFindings($node->type, $node),
            $node instanceof Stmt\ClassMethod, $node instanceof Stmt\Function_, $node instanceof Expr\Closure,
            $node instanceof Expr\ArrowFunction => self::typeFindings($node->getReturnType(), $node),
            $node instanceof Stmt\Property => self::typeFindings($node->type, $node),
            $node instanceof Stmt\Class_ => array_map(
                fn (string $name) => self::finding($node, "a class extending {$name}", self::CONSTRUCTION_HINT),
                self::natives(array_map(
                    fn (Name $name) => $name->toString(),
                    [...($node->extends === null ? [] : [$node->extends]), ...$node->implements],
                )),
            ),
            default => [],
        };
    }

    /**
     * @return list<array{line: int, message: string}>
     */
    private function functionFindings(Expr\FuncCall $node): array
    {
        if (! $node->name instanceof Name) {
            return [];
        }

        $function = strtolower(ltrim($node->name->toString(), '\\'));

        return isset(self::TYPE_FUNCTIONS[$function])
            ? [self::finding($node, "{$function}()", self::TYPE_FUNCTIONS[$function])]
            : [];
    }

    /**
     * @return list<array{line: int, message: string}>
     */
    private function instanceofFindings(Expr\Instanceof_ $node): array
    {
        if ($node->class instanceof Expr) {
            return in_array('string', $this->typesOf($node->class), true)
                ? [self::finding($node, 'instanceof on a type held as a name', 'Reflector::of($type)->isInstance($value)')]
                : [];
        }

        return array_map(
            fn (string $name) => self::finding($node, "instanceof {$name}", self::CONSTRUCTION_HINT),
            self::natives([$node->class->toString()]),
        );
    }

    /**
     * @return list<array{line: int, message: string}>
     */
    private function methodFindings(Expr\MethodCall|Expr\NullsafeMethodCall $node): array
    {
        if (! $node->name instanceof Identifier) {
            return [];
        }

        $method = $node->name->toString();
        $receiver = $this->typesOf($node->var);
        $natives = self::natives($receiver);

        if ($natives !== []) {
            $hint = self::WRAPPER_METHODS[strtolower($method)] ?? self::METHOD_HINT;

            return [self::finding($node, implode('|', $natives)."::{$method}()", $hint)];
        }

        // Only a receiver the code declares mixed, or leaves untyped, is unknown; one the reader cannot follow is not.
        $isUnknown = in_array('mixed', $receiver, true);

        return $isUnknown && in_array(strtolower($method), self::REFLECTION_METHODS, true)
            ? [self::finding(
                $node,
                "{$method}() on a receiver of unknown type",
                'an explicit type for the receiver, so the reflection check can decide',
            )]
            : [];
    }

    /**
     * The class names an expression's value is declared to be, 'string' for a class name held as text, 'mixed' when
     * declared mixed, and none when nothing declares it.
     *
     * @return list<string>
     */
    private function typesOf(Expr $expression, int $depth = 0): array
    {
        if ($depth > self::DEEPEST) {
            return [];
        }

        return match (true) {
            $expression instanceof Expr\New_ && $expression->class instanceof Name => [$expression->class->toString()],
            $expression instanceof Expr\ClassConstFetch && $expression->class instanceof Name
                && $expression->name instanceof Identifier
                && $expression->name->toString() === 'class' => [$expression->class->toString(), 'string'],
            $expression instanceof Expr\Variable && is_string($expression->name) => $this->variableTypes($expression, $depth),
            $expression instanceof Expr\PropertyFetch => $this->propertyTypes($expression),
            $expression instanceof Expr\MethodCall, $expression instanceof Expr\NullsafeMethodCall => $this->answerTypes(
                $expression,
                $depth,
            ),
            $expression instanceof Expr\StaticCall && $expression->class instanceof Name => self::natives([$expression->class->toString()]),
            default => [],
        };
    }

    /**
     * What a variable is declared or given in its function: its parameter type, the value assigned to it, the class
     * name it holds, or the element of the list it iterates.
     *
     * @return list<string>
     */
    private function variableTypes(Expr\Variable $variable, int $depth): array
    {
        $function = self::enclosing($variable, Node\FunctionLike::class);

        if (! $function instanceof Node\FunctionLike) {
            return [];
        }

        foreach ($function->getParams() as $param) {
            if ($param->var instanceof Expr\Variable && $param->var->name === $variable->name) {
                return $param->type === null ? ['mixed'] : self::namesIn($param->type);
            }
        }

        $finder = new NodeFinder();

        foreach ($finder->findInstanceOf((array) $function->getStmts(), Expr\Assign::class) as $assign) {
            if ($assign->var instanceof Expr\Variable && $assign->var->name === $variable->name
                && $assign->getStartLine() <= $variable->getStartLine()) {
                return $this->typesOf($assign->expr, $depth + 1);
            }
        }

        foreach ($finder->findInstanceOf((array) $function->getStmts(), Stmt\Foreach_::class) as $loop) {
            if ($loop->valueVar instanceof Expr\Variable && $loop->valueVar->name === $variable->name) {
                return array_map(fn (string $type) => rtrim($type, '[]'), $this->typesOf($loop->expr, $depth + 1));
            }
        }

        return [];
    }

    /**
     * @return list<string>
     */
    private function propertyTypes(Expr\PropertyFetch $fetch): array
    {
        $class = self::enclosing($fetch, Stmt\ClassLike::class);

        if (! $class instanceof Stmt\ClassLike || ! $fetch->name instanceof Identifier) {
            return [];
        }

        foreach ($class->getProperties() as $property) {
            foreach ($property->props as $declared) {
                if ($declared->name->toString() === $fetch->name->toString()) {
                    return $property->type === null ? [] : self::namesIn($property->type);
                }
            }
        }

        return [];
    }

    /**
     * What a method call answers: a native reflector's known answer, or the return type or @return tag of a method of
     * the same class called on $this.
     *
     * @return list<string>
     */
    private function answerTypes(Expr\MethodCall|Expr\NullsafeMethodCall $call, int $depth): array
    {
        if (! $call->name instanceof Identifier) {
            return [];
        }

        $method = strtolower($call->name->toString());

        if (self::natives($this->typesOf($call->var, $depth + 1)) !== []) {
            return isset(self::NATIVE_ANSWERS[$method]) ? [self::NATIVE_ANSWERS[$method]] : [];
        }

        $class = self::enclosing($call, Stmt\ClassLike::class);
        $isOwn = $call->var instanceof Expr\Variable && $call->var->name === 'this';
        $declared = $isOwn && $class instanceof Stmt\ClassLike ? $class->getMethod($call->name->toString()) : null;

        if ($declared === null) {
            return [];
        }

        // A tag is read only where it names a native reflector plainly: a short name could be one of the project's own.
        $isNativeTag = preg_match(
            '/@return\s+\\\\?(Reflection\w*)\b/',
            (string) $declared->getDocComment()?->getText(),
            $found,
        ) === 1;
        $tag = $isNativeTag ? [$found[1]] : [];

        return $tag !== [] ? $tag : ($declared->returnType === null ? [] : self::namesIn($declared->returnType));
    }

    /**
     * @param  list<Stmt\ClassLike>  $classes
     * @return list<array{line: int, message: string}>
     */
    private function publicSignatureFindings(array $classes): array
    {
        $found = [];

        foreach ($classes as $class) {
            foreach ($class->getMethods() as $method) {
                if (! $method->isPublic() || $method->name->toLowerString() === '__construct') {
                    continue;
                }

                $types = [$method->returnType, ...array_map(fn (Param $param) => $param->type, $method->params)];
                array_push($found, ...self::signatureFindings($method, $types));
            }

            foreach ($class->getProperties() as $property) {
                if ($property->isPublic()) {
                    array_push($found, ...self::signatureFindings($property, [$property->type]));
                }
            }
        }

        return $found;
    }

    /**
     * @param  list<Identifier|Name|ComplexType|null>  $types
     * @return list<array{line: int, message: string}>
     */
    private static function signatureFindings(Node $node, array $types): array
    {
        $names = array_merge([], ...array_map(fn ($type) => $type === null ? [] : self::namesIn($type), $types));

        return array_map(
            fn (string $name) => self::finding(
                $node,
                "{$name} in a public signature",
                'a private native handle and a public answer that names no native reflector',
            ),
            self::natives($names),
        );
    }

    /**
     * @return list<array{line: int, message: string}>
     */
    private static function typeFindings(Identifier|Name|ComplexType|null $type, Node $node): array
    {
        return array_map(
            fn (string $name) => self::finding($node, "{$name} type", 'a Reflector or the answer it gives'),
            self::natives($type === null ? [] : self::namesIn($type)),
        );
    }

    /**
     * @return list<string>
     */
    private static function namesIn(Identifier|Name|ComplexType $type): array
    {
        return match (true) {
            $type instanceof NullableType => self::namesIn($type->type),
            $type instanceof UnionType, $type instanceof IntersectionType => array_merge(
                [],
                ...array_map(self::namesIn(...), $type->types),
            ),
            $type instanceof Name => [$type->toString()],
            $type instanceof Identifier => [$type->toLowerString()],
            default => [],
        };
    }

    /**
     * @param  list<string>  $names
     * @return list<string>
     */
    private static function natives(array $names): array
    {
        return array_values(array_unique(array_filter(
            array_map(fn (string $name) => ltrim(rtrim($name, '[]'), '\\'), $names),
            fn (string $name) => in_array(strtolower($name), self::NATIVE_REFLECTORS, true),
        )));
    }

    /**
     * @template TNode of Node
     *
     * @param  class-string<TNode>  $type
     * @return TNode|null
     */
    private static function enclosing(Node $node, string $type): Node|null
    {
        $parent = $node->getAttribute('parent');

        while ($parent instanceof Node && ! $parent instanceof $type) {
            $parent = $parent->getAttribute('parent');
        }

        return $parent instanceof $type ? $parent : null;
    }

    /**
     * @return array{line: int, message: string}
     */
    private static function finding(Node $node, string $message, string $hint): array
    {
        return ['line' => $node->getStartLine(), 'message' => "{$message}\nUse {$hint}."];
    }
}
