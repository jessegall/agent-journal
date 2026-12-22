<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use App\Engine\Bus\Attributes\Target;
use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ProjectNameReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\FilledOptionWriter;

/**
 * An Option parameter of a constructor or static method that every call fills with new Some(...) or Some::create(...)
 * is needless: it is the plain value. A class of Laravel Data, built from arrays too, is left out.
 *
 * @phpstan-type ParameterFact array{type: 'parameter', target: string, position: int, name: string, line: int, path: string}
 * @phpstan-type CallFact array{type: 'call', target: string, position: int, arguments: list<string>, named: array<string, string>}
 *
 * @extends CodeValidator<ParameterFact|CallFact>
 */
final readonly class FilledOptionValidator extends CodeValidator
{
    /**
     * The Option classes a parameter may be typed with, the engine's and the library's.
     */
    private const array OPTION_CLASSES = ['App\\Engine\\Options\\Option', 'PhpOption\\Option'];

    /**
     * The Some classes an argument may make, the engine's and the library's.
     */
    private const array SOME_CLASSES = ['App\\Engine\\Options\\Some', 'PhpOption\\Some'];

    /**
     * The base classes whose objects are also built from arrays, so not every construction is a call in the code.
     */
    private const array BUILT_FROM_ARRAYS = [
        'Spatie\\LaravelData\\Data',
        'Spatie\\LaravelData\\Dto',
        'Spatie\\LaravelData\\Resource',
        'App\\Engine\\Data\\JournalData',
        'App\\Engine\\Data\\JournalDto',
        'App\\Engine\\Data\\JournalResource',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'filled-option:2';
    }

    /**
     * The code and its tests, since a test that passes None is a call the Option serves.
     */
    #[Override]
    public function paths(): array
    {
        return self::codeWithTests();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = ProjectNameReader::projectPath($file->path, base_path());

        return [...self::parametersIn($path, $file->statements), ...self::callsIn($file->statements)];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $findings = [];

        foreach (self::filledOf(array_merge([], ...array_values($facts))) as $parameter) {
            $findings[] = "{$parameter['path']}:{$parameter['line']}\t{$parameter['target']} \${$parameter['name']}";
        }

        sort($findings);

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new FilledOptionWriter();
    }

    /**
     * The Option parameters among the facts that every call fills with a Some.
     *
     * @param  list<ParameterFact|CallFact>  $facts
     * @return list<ParameterFact>
     */
    public static function filledOf(array $facts): array
    {
        $parameters = [];
        $calls = [];

        foreach ($facts as $fact) {
            if ($fact['type'] === 'parameter') {
                $parameters[] = $fact;
            } else {
                $calls[$fact['target']][] = $fact;
            }
        }

        $filled = [];

        foreach ($parameters as $parameter) {
            $targetCalls = $calls[$parameter['target']] ?? [];

            if ($targetCalls !== [] && self::isAlwaysFilled($parameter, $targetCalls)) {
                $filled[] = $parameter;
            }
        }

        return $filled;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Take the plain value: every call fills this Option with new Some(...). Fix them all with php tools/'
            .'refactor filled-options --apply';
    }

    /**
     * Each Option parameter of a constructor or static method of the file's classes, outside classes built from arrays.
     *
     * @param  string  $path
     * @param  array<Node>  $statements
     * @return list<ParameterFact>
     */
    public static function parametersIn(string $path, array $statements): array
    {
        $facts = [];

        if (self::isTestPath($path)) {
            return [];
        }

        foreach (NodeIndex::findInstanceOf($statements, ClassLike::class) as $class) {
            $className = $class->namespacedName?->toString();

            if ($className === null || self::isBuiltFromArrays($class)) {
                continue;
            }

            foreach ($class->getMethods() as $method) {
                if ($method->name->toString() !== '__construct' && ! $method->isStatic()) {
                    continue;
                }

                foreach ($method->params as $position => $parameter) {
                    if (self::isOption($parameter) && ! self::isTarget($parameter)) {
                        $facts[] = [
                            'type' => 'parameter',
                            'target' => self::targetOf($className, $method),
                            'position' => $position,
                            'name' => self::nameOf($parameter),
                            'line' => $parameter->getStartLine(),
                            'path' => $path,
                        ];
                    }
                }
            }
        }

        return $facts;
    }

    /**
     * Whether the parameter names a record the bus loads: as an Option it gives none for a record that is gone.
     */
    private static function isTarget(Param $parameter): bool
    {
        return array_any(
            NodeIndex::findInstanceOf($parameter->attrGroups, Attribute::class),
            static fn (Attribute $attribute): bool => $attribute->name->getLast() === class_basename(Target::class),
        );
    }

    /**
     * Each construction with new and each static call on a named class in the file, with what fills each argument.
     *
     * @param  array<Node>  $statements
     * @return list<CallFact>
     */
    public static function callsIn(array $statements): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($statements, New_::class) as $new) {
            if ($new->class instanceof Name) {
                $facts[] = self::callFact(self::resolvedOf($new->class).'::__construct', $new->getArgs());
            }
        }

        foreach (NodeIndex::findInstanceOf($statements, StaticCall::class) as $call) {
            $isNamed = $call->class instanceof Name
                && $call->name instanceof Node\Identifier
                && ! $call->isPartialFunctionApplication();

            if ($isNamed && ! in_array(strtolower($call->class->toString()), ['self', 'static', 'parent'], true)) {
                $target = self::resolvedOf($call->class).'::'.strtolower($call->name->toString());

                $facts[] = self::callFact($target, $call->getArgs());
            }
        }

        return $facts;
    }

    /**
     * One call's fact: what fills each argument by its place, and each named one by its name.
     *
     * @param  string  $target
     * @param  array<Arg>  $arguments
     * @return CallFact
     */
    private static function callFact(string $target, array $arguments): array
    {
        $byPosition = [];
        $byName = [];

        foreach ($arguments as $argument) {
            $filling = $argument->unpack ? 'spread' : self::fillingOf($argument);

            if ($argument->name !== null) {
                $byName[$argument->name->toString()] = $filling;
            } else {
                $byPosition[] = $filling;
            }
        }

        return [
            'type' => 'call',
            'target' => $target,
            'position' => 0,
            'arguments' => $byPosition,
            'named' => $byName,
        ];
    }

    /**
     * Whether every call fills the parameter with a Some, and no call spreads its arguments.
     *
     * @param  ParameterFact  $parameter
     * @param  list<CallFact>  $calls
     * @return bool
     */
    private static function isAlwaysFilled(array $parameter, array $calls): bool
    {
        foreach ($calls as $call) {
            $arguments = $call['arguments'];
            $filling = $call['named'][$parameter['name']] ?? $arguments[$parameter['position']] ?? 'missing';

            if ($filling !== 'some' || in_array('spread', $arguments, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * What fills the argument: a Some made in place, or anything else.
     */
    private static function fillingOf(Arg $argument): string
    {
        $value = $argument->value;
        $isNewSome = $value instanceof New_ && $value->class instanceof Name && self::isSomeClass($value->class);

        $isSomeCreate = $value instanceof StaticCall && $value->class instanceof Name
            && self::isSomeClass($value->class) && $value->name instanceof Node\Identifier
            && $value->name->toString() === 'create';

        if ($isNewSome || $isSomeCreate) {
            return 'some';
        }

        return 'other';
    }

    /**
     * Whether the file is a test or a fixture, whose calls count but whose own parameters are not judged.
     */
    private static function isTestPath(string $path): bool
    {
        $isTest = str_starts_with($path, 'tests/') || str_contains($path, '/tests/');

        return $isTest && ! str_contains($path, 'tests/Fixtures/');
    }

    /**
     * Whether the parameter is typed as an Option.
     */
    private static function isOption(Param $parameter): bool
    {
        return $parameter->type instanceof Name && in_array(self::resolvedOf($parameter->type), self::OPTION_CLASSES, true);
    }

    /**
     * Whether the class extends a base whose objects are built from arrays too.
     */
    private static function isBuiltFromArrays(ClassLike $class): bool
    {
        return $class instanceof Class_ && $class->extends !== null
            && in_array(self::resolvedOf($class->extends), self::BUILT_FROM_ARRAYS, true);
    }

    /**
     * The method a call reaches, as Class::method.
     */
    private static function targetOf(string $className, ClassMethod $method): string
    {
        return $className.'::'.strtolower($method->name->toString());
    }

    /**
     * The parameter's name without its dollar sign.
     */
    private static function nameOf(Param $parameter): string
    {
        if ($parameter->var instanceof Node\Expr\Variable && is_string($parameter->var->name)) {
            return $parameter->var->name;
        }

        return '';
    }

    /**
     * Whether the name stands for a Some class.
     */
    public static function isSomeClass(Name $name): bool
    {
        return in_array(self::resolvedOf($name), self::SOME_CLASSES, true);
    }

    /**
     * The full name the name stands for in its file.
     */
    public static function resolvedOf(Name $name): string
    {
        return $name->getAttribute('resolvedName', $name)->toString();
    }

    // ----------[ Tests ]----------

    /**
     * An Option every call fills with a Some is found; one some call fills with None or an option it has passes.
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
                return [
                    new FixtureCase(
                        'an Option every call fills with a Some is found, one filled otherwise somewhere passes',
                        ['tests/Fixtures/FilledOptions'],
                        [
                            "tests/Fixtures/FilledOptions/Greeting.php:18\t"
                                .'Tests\\Fixtures\\FilledOptions\\Greeting::__construct $sender',
                        ],
                    ),
                ];
            }
        };
    }
}
