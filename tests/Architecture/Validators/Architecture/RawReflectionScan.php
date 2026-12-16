<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use Override;
use PhpParser\Node;
use PhpParser\Node\ComplexType;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DeclaredTypeReader;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Native PHP reflection outside the wrapper's own files: a native reflector made, called, typed, extended or asked
 * about, and PHP's functions that ask about a type by its name, each with the wrapper call to use. Inside a wrapper
 * file only a public signature that names a native reflector is found.
 *
 * @extends CodeValidator<array{line: int, message: string}>
 */
final readonly class RawReflectionScan extends CodeValidator
{
    /**
     * The files that implement the wrapper on native reflection, relative to the project root.
     */
    public const array WRAPPER_FILES = [
        'app/Engine/Reflection/Enums/AttributeMatch.php',
        'app/Engine/Reflection/SelectedAttribute.php',
        'app/Engine/Reflection/Concerns/InspectsDeclaredType.php',
        'app/Engine/Reflection/DeclarationAttributeCollection.php',
        'app/Engine/Reflection/DeclaredType.php',
        'app/Engine/Reflection/ReflectedEnumCase.php',
        'app/Engine/Reflection/ReflectedMethod.php',
        'app/Engine/Reflection/ReflectedParameter.php',
        'app/Engine/Reflection/ReflectedProperty.php',
        'app/Engine/Reflection/ReflectorCache.php',
        'app/Engine/Reflection/SourceNodeAttributeReader.php',
        'app/Engine/Reflection/Reflector.php',
        'tests/Architecture/Engine/SelfTestCase.php',
    ];

    /**
     * PHP's own reflection classes and interfaces, lowercase.
     */
    private const array NATIVE_REFLECTORS = [
        'reflection',
        'reflectionattribute',
        'reflectionclass',
        'reflectionclassconstant',
        'reflectionconstant',
        'reflectionenum',
        'reflectionenumbackedcase',
        'reflectionenumunitcase',
        'reflectionextension',
        'reflectionfiber',
        'reflectionfunction',
        'reflectionfunctionabstract',
        'reflectiongenerator',
        'reflectionintersectiontype',
        'reflectionmethod',
        'reflectionnamedtype',
        'reflectionobject',
        'reflectionparameter',
        'reflectionproperty',
        'reflectionreference',
        'reflectiontype',
        'reflectionuniontype',
        'reflectionzendextension',
        'reflector',
    ];

    /**
     * Method names only native reflectors answer in this project; on a receiver of no declared type they need one.
     */
    private const array REFLECTION_METHODS = [
        'getattributes',
        'getbackingtype',
        'getcases',
        'getconstructor',
        'getdeclaringclass',
        'getdoccomment',
        'getinterfacenames',
        'getmethods',
        'getparentclass',
        'getproperties',
        'getreturntype',
        'gettraitnames',
        'implementsinterface',
        'issubclassof',
        'newinstanceargs',
        'newinstancewithoutconstructor',
        'newlazyghost',
        'newlazyproxy',
    ];

    /**
     * What a native reflector's method answers, by lowercase method name; a trailing [] marks a list of them.
     */
    private const array NATIVE_REPLIES = [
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

    /**
     * The wrapper methods.
     */
    private const array WRAPPER_METHODS = [
        'getattributes' => 'Reflector::attributes(X::class), attribute(X::class) or hasAttribute(X::class)',
        'newinstance' => 'Reflector::attribute(X::class), which builds the attribute',
    ];

    /**
     * The type functions.
     */
    private const array TYPE_FUNCTIONS = [
        'class_exists' => 'Reflector::isExistingClass($name)',
        'class_implements' => 'Reflector::of($target)->interfaces()',
        'class_uses' => 'Reflector::of($target)->traits() or ->uses(X::class)',
        'enum_exists' => 'Reflector::exists($name) and Reflector::of($name)->isEnum()',
        'get_parent_class' => 'Reflector::of($target)->parent()',
        'interface_exists' => 'Reflector::exists($name) and Reflector::of($name)->isInterface()',
        'is_a' => 'Reflector::matchesType($name, X::class) or Reflector::of(X::class)->isInstance($value)',
        'is_subclass_of' => 'Reflector::extendsType($name, X::class) or Reflector::of($target)->isSubclassOf(X::class)',
        'method_exists' => 'Reflector::of($target)->hasMethod($name)',
        'property_exists' => 'Reflector::of($target)->hasProperty($name)',
        'trait_exists' => 'Reflector::exists($name) and Reflector::of($name)->isTrait()',
    ];

    /**
     * The instantiation hint.
     */
    private const string INSTANTIATION_HINT = 'Reflector::of($target), or reflect() of the Reflects trait';

    /**
     * The method hint.
     */
    private const string METHOD_HINT = 'the Reflector answer for it; add that answer to the wrapper when it has none';

    private DeclaredTypeReader $types;

    // ----------[ Rule ]----------

    /**
     * @param  list<string>  $wrapperFiles  the files allowed to use native reflection, relative to the project root
     * @param  string  $root
     */
    public function __construct(private array $wrapperFiles = self::WRAPPER_FILES, private string $root = '')
    {
        $this->types = new DeclaredTypeReader(fn (array $receivers, string $method) => self::natives($receivers) === []
            ? null
            : (isset(self::NATIVE_REPLIES[$method]) ? [self::NATIVE_REPLIES[$method]] : []));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'raw-reflection-3-'.md5(implode(',', $this->wrapperFiles));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $relative = ltrim(substr($file->path, strlen($this->root === '' ? base_path() : $this->root)), '/');

        if (in_array($relative, $this->wrapperFiles, true)) {
            return $this->publicSignatureFindings(NodeIndex::findInstanceOf($file->statements, Stmt\ClassLike::class));
        }

        $found = [];

        foreach (NodeIndex::find($file->statements, self::isJudged(...)) as $node) {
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
     * @param  Node  $node
     * @return list<array{line: int, message: string}>
     */
    private function findingsOf(Node $node): array
    {
        return match (true) {
            $node instanceof Expr\New_ => array_map(
                fn (string $name) => self::finding($node, "new {$name}", self::INSTANTIATION_HINT),
                self::natives(match (true) {
                    $node->class instanceof Name => [$node->class->toString()],
                    $node->class instanceof Expr => $this->types->typesOf($node->class),
                    default => [],
                }),
            ),
            $node instanceof Expr\StaticCall && $node->class instanceof Name && $node->name instanceof Identifier => array_map(
                fn (string $name) => self::finding($node, "{$name}::{$node->name->toString()}()", self::INSTANTIATION_HINT),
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
                fn (string $name) => self::finding($node, "a class extending {$name}", self::INSTANTIATION_HINT),
                self::natives(array_map(
                    fn (Name $name) => $name->toString(),
                    [
                        ...($node->extends === null ? [] : [$node->extends]),
                        ...$node->implements,
                    ],
                )),
            ),
            default => [],
        };
    }

    /**
     * @param  Expr\FuncCall  $node
     * @return list<array{line: int, message: string}>
     */
    private function functionFindings(Expr\FuncCall $node): array
    {
        if (! $node->name instanceof Name) {
            return [];
        }

        $function = strtolower(ltrim($node->name->toString(), '\\'));

        if (isset(self::TYPE_FUNCTIONS[$function])) {
            return [
                self::finding($node, "{$function}()", self::TYPE_FUNCTIONS[$function]),
            ];
        }

        return [];
    }

    /**
     * @param  Expr\Instanceof_  $node
     * @return list<array{line: int, message: string}>
     */
    private function instanceofFindings(Expr\Instanceof_ $node): array
    {
        if ($node->class instanceof Expr) {
            if (in_array('string', $this->types->typesOf($node->class), true)) {
                return [
                    self::finding($node, 'instanceof on a type held as a name', 'Reflector::of($type)->isInstance($value)'),
                ];
            }

            return [];
        }

        $natives = self::natives([$node->class->toString()]);

        return array_map(
            fn (string $name) => self::finding($node, "instanceof {$name}", self::INSTANTIATION_HINT),
            $natives,
        );
    }

    /**
     * @param  Expr\MethodCall|Expr\NullsafeMethodCall  $node
     * @return list<array{line: int, message: string}>
     */
    private function methodFindings(Expr\MethodCall|Expr\NullsafeMethodCall $node): array
    {
        if (! $node->name instanceof Identifier) {
            return [];
        }

        $method = $node->name->toString();
        $receiver = $this->types->typesOf($node->var);
        $natives = self::natives($receiver);

        if ($natives !== []) {
            $hint = self::WRAPPER_METHODS[strtolower($method)] ?? self::METHOD_HINT;

            return [
                self::finding($node, implode('|', $natives)."::{$method}()", $hint),
            ];
        }

        // Only a receiver the code declares mixed, or leaves untyped, is unknown; one the reader cannot follow is not.
        $isUnknown = in_array('mixed', $receiver, true);

        if ($isUnknown && in_array(strtolower($method), self::REFLECTION_METHODS, true)) {
            return [
                self::finding(
                    $node,
                    "{$method}() on a receiver of unknown type",
                    'an explicit type for the receiver, so the reflection check can decide',
                ),
            ];
        }

        return [];
    }

    /**
     * @param  array<Stmt\ClassLike>  $classes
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

                $types = [
                    $method->returnType,
                    ...array_map(fn (Param $parameter) => $parameter->type, $method->params),
                ];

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
     * @param  Node  $node
     * @param  array<Identifier|Name|ComplexType|null>  $types
     * @return list<array{line: int, message: string}>
     */
    private static function signatureFindings(Node $node, array $types): array
    {
        $names = array_merge([], ...array_map(fn ($type) => $type === null ? [] : DeclaredTypeReader::namesIn($type), $types));

        $natives = self::natives($names);

        return array_map(
            fn (string $name) => self::finding(
                $node,
                "{$name} in a public signature",
                'a private native handle and a public answer that names no native reflector',
            ),
            $natives,
        );
    }

    /**
     * @param  Identifier|Name|ComplexType|null  $type
     * @param  Node  $node
     * @return list<array{line: int, message: string}>
     */
    private static function typeFindings(Identifier|Name|ComplexType|null $type, Node $node): array
    {
        $natives = self::natives($type === null ? [] : DeclaredTypeReader::namesIn($type));

        return array_map(
            fn (string $name) => self::finding($node, "{$name} type", 'a Reflector or the answer it gives'),
            $natives,
        );
    }

    /**
     * @param  array<string>  $names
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
     * @param  Node  $node
     * @param  string  $message
     * @param  string  $hint
     * @return array{line: int, message: string}
     */
    private static function finding(Node $node, string $message, string $hint): array
    {
        return [
            'line' => $node->getStartLine(),
            'message' => "{$message}\nUse {$hint}.",
        ];
    }

    // ----------[ Tests ]----------

    /**
     * Native reflection is used only inside the wrapper's own files: anywhere else a native reflector, or a PHP function
     * that asks about a type by its name, is found with the wrapper call to use; inside those files a public signature
     * naming a native reflector is found, so native handles never leave the wrapper.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [new FixtureCase('no code outside the wrapper uses native reflection', ['tests/Fixtures/RawReflection'], [['line' => 18, 'message' => 'new ReflectionClass
Use Reflector::of($target), or reflect() of the Reflects trait.'], ['line' => 23, 'message' => 'new ReflectionMethod
Use Reflector::of($target), or reflect() of the Reflects trait.'], ['line' => 28, 'message' => 'ReflectionProperty::getAttributes()
Use Reflector::attributes(X::class), attribute(X::class) or hasAttribute(X::class).'], ['line' => 33, 'message' => 'ReflectionProperty::getAttributes()
Use Reflector::attributes(X::class), attribute(X::class) or hasAttribute(X::class).'], ['line' => 34, 'message' => 'ReflectionAttribute::newInstance()
Use Reflector::attribute(X::class), which builds the attribute.'], ['line' => 38, 'message' => 'ReflectionNamedType type
Use a Reflector or the answer it gives.'], ['line' => 40, 'message' => 'instanceof ReflectionUnionType
Use Reflector::of($target), or reflect() of the Reflects trait.'], ['line' => 45, 'message' => 'ReflectionMethod::createFromMethodName()
Use Reflector::of($target), or reflect() of the Reflects trait.'], ['line' => 52, 'message' => 'new ReflectionClass
Use Reflector::of($target), or reflect() of the Reflects trait.'], ['line' => 57, 'message' => 'getAttributes() on a receiver of unknown type
Use an explicit type for the receiver, so the reflection check can decide.'], ['line' => 65, 'message' => 'new ReflectionProperty
Use Reflector::of($target), or reflect() of the Reflects trait.'], ['line' => 70, 'message' => 'class_exists()
Use Reflector::isExistingClass($name).'], ['line' => 71, 'message' => 'is_subclass_of()
Use Reflector::extendsType($name, X::class) or Reflector::of($target)->isSubclassOf(X::class).'], ['line' => 72, 'message' => 'method_exists()
Use Reflector::of($target)->hasMethod($name).'], ['line' => 73, 'message' => 'instanceof on a type held as a name
Use Reflector::of($type)->isInstance($value).'], ['line' => 17, 'message' => 'ReflectionClass type
Use a Reflector or the answer it gives.'], ['line' => 21, 'message' => 'new ReflectionClass
Use Reflector::of($target), or reflect() of the Reflects trait.'], ['line' => 26, 'message' => 'ReflectionClass::getName()
Use the Reflector answer for it; add that answer to the wrapper when it has none.'], ['line' => 32, 'message' => 'ReflectionClass type
Use a Reflector or the answer it gives.']]), new FixtureCase('a wrapper file uses native reflection and keeps it out of its public signature', ['tests/Fixtures/RawReflection/RawReflectionWrapper.php'], [['line' => 32, 'message' => 'ReflectionClass in a public signature
Use a private native handle and a public answer that names no native reflector.']], configuredValidator: new RawReflectionScan(['tests/Fixtures/RawReflection/RawReflectionWrapper.php']))];
            }

            public function test_native_reflection_is_found_by_its_resolved_name_and_its_receivers_declared_type(): void
            {
                $this->assertSame(
                    [
                        18,
                        23,
                        28,
                        33,
                        34,
                        38,
                        40,
                        45,
                        52,
                        57,
                        65,
                        70,
                        71,
                        72,
                        73,
                    ],
                    $this->findings(new RawReflectionScan(), 'RawReflectionUse.php'),
                );
            }

            public function test_the_wrapper_an_eloquent_record_read_a_factory_and_a_comment_pass(): void
            {
                $scan = new RawReflectionScan();

                $this->assertSame([], [
                    ...$this->findings($scan, 'RawReflectionControl.php'),
                    ...$this->findings($scan, 'RawReflectionFactory.php'),
                ]);
            }

            public function test_a_wrapper_file_uses_native_reflection_and_keeps_it_out_of_its_public_signature(): void
            {
                $scan = new RawReflectionScan(['tests/Fixtures/RawReflection/RawReflectionWrapper.php']);

                $this->assertSame([32], $this->findings($scan, 'RawReflectionWrapper.php'));
            }

            public function test_no_code_outside_the_wrapper_uses_native_reflection(): void
            {
                $found = [];
                $paths = self::projectPaths();
                $files = CodeValidatorRegistry::findingsByFile(RawReflectionScan::class, $paths);

                foreach ($files as $path => $findings) {
                    foreach ($findings as $finding) {
                        $found[] = substr($path, strlen(base_path()) + 1).":{$finding['line']} {$finding['message']}";
                    }
                }

                $this->assertNoResults($found, implode("\n", $found));
            }

            /** @return list<string> */
            private static function projectPaths(): array
            {
                $roots = [
                    app_path(),
                    base_path('tests'),
                    ...DomainFileReader::domainCode(),
                ];

                $domainTests = DomainFileReader::domainFolders('tests');
                $paths = DomainFileReader::in([...$roots, ...$domainTests]);
                $projectPaths = array_filter($paths, self::isProjectCode(...));

                return array_values($projectPaths);
            }

            /**
             * Whether the file is the project's code, not a fixture that reflects natively on purpose: this rule's own, or
             * the purity rule's, whose impure validator tries every way around the parsed file.
             */
            private static function isProjectCode(string $path): bool
            {
                $fixtures = dirname(__DIR__, 3).'/Fixtures/';

                return ! str_starts_with($path, $fixtures.'RawReflection/') && ! str_starts_with($path, $fixtures.'PureValidators/');
            }

            /**
             * @param  RawReflectionScan  $scan
             * @param  string  $fixture
             * @return list<int>
             */
            private function findings(RawReflectionScan $scan, string $fixture): array
            {
                $file = dirname(__DIR__, 3)."/Fixtures/RawReflection/{$fixture}";

                return array_column(CodeValidatorRegistry::findings($scan, [$file]), 'line');
            }
        };
    }
}
