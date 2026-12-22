<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use App\Engine\Reflection\Reflector;
use Illuminate\Support\Facades\DB;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Stmt;
use PhpParser\PrettyPrinter\Standard;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The static calls of a file that should go through an instance: one class and method called again with the same
 * arguments in one function body, and a static Reflector call inside an instance method of a class the container
 * builds, which takes the ReflectorFactory instead.
 *
 * @extends CodeValidator<array{line: int, call: string, reason: string}>
 */
final readonly class StaticFactoryScan extends CodeValidator
{
    /**
     * The repeated.
     */
    public const string REPEATED = 'repeated';

    /**
     * The injectable.
     */
    public const string INJECTABLE = 'injectable';

    /**
     * The Reflector's static answers that make no Reflector, so a class the container builds asks them of the
     * Reflector itself: whether a name loads, what keeps it from loading and what it stands below.
     */
    private const array NOT_FACTORIES = [
        'exists',
        'isStrictSubtype',
        'matchesType',
        'missingTypeOf',
        'documentationOf',
    ];

    /**
     * The types a class is handed by whoever makes it, never by the container: a closure and a query.
     */
    private const array HANDED_TYPES = ['Closure', 'Builder'];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'static-factories-10';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $printer = new Standard();
        $results = [];

        /** @var list<FunctionLike&Node> $functions */
        $functions = NodeIndex::findInstanceOf($file->statements, FunctionLike::class);

        foreach ($functions as $function) {
            $seen = [];

            foreach (self::selfStaticCalls($function) as $call) {
                if (! $call->class instanceof Node\Name || ! $call->name instanceof Node\Identifier) {
                    continue;
                }

                $printed = $call->class->toString().'::'.$call->name->toString();

                if ($call->class->toString() === Reflector::class
                    && ! in_array($call->name->toString(), self::NOT_FACTORIES, true)
                    && self::isInjectableInstanceMethod($function)) {
                    $results[] = [
                        'line' => $call->getStartLine(),
                        'call' => $printed,
                        'reason' => self::INJECTABLE,
                    ];
                }

                if ($call->args === []
                    || $call->isPartialFunctionApplication()
                    || $call->class->isSpecialClassName()
                    || $call->class->toString() === DB::class
                    || self::buildsAFailure($call->class)) {
                    continue;
                }

                $arguments = array_map(
                    fn (Node\Arg|Node\ArgPlaceholder|Node\VariadicPlaceholder $argument) => $argument instanceof Node\Arg
                        ? ($argument->name === null ? '' : $argument->name->toString().': ')
                            .$printer->prettyPrintExpr($argument->value)
                        : '...',
                    $call->args,
                );

                $key = $printed.'('.implode(', ', $arguments).')';

                if (isset($seen[$key])) {
                    $results[] = [
                        'line' => $call->getStartLine(),
                        'call' => $key,
                        'reason' => self::REPEATED,
                    ];

                    continue;
                }

                $seen[$key] = true;
            }
        }

        return $results;
    }

    /**
     * The static calls a function makes itself, leaving out those of a closure or function nested in it.
     *
     * @param  FunctionLike  $function
     * @return list<Expr\StaticCall>
     */
    private static function selfStaticCalls(FunctionLike $function): array
    {
        $calls = [];
        $pending = $function->getStmts() ?? [];

        if ($function instanceof Expr\ArrowFunction) {
            $pending = [$function->expr];
        }

        while ($pending !== []) {
            $node = array_shift($pending);

            if (! $node instanceof Node || $node instanceof FunctionLike || $node instanceof Stmt\ClassLike) {
                continue;
            }

            if ($node instanceof Expr\StaticCall) {
                $calls[] = $node;
            }

            foreach ($node->getSubNodeNames() as $name) {
                $child = $node->{$name};

                array_push($pending, ...(is_array($child) ? $child : [$child]));
            }
        }

        usort(
            $calls,
            fn (Expr\StaticCall $left, Expr\StaticCall $right) => $left->getStartFilePos() <=> $right->getStartFilePos(),
        );

        return $calls;
    }

    /**
     * Whether the class is a named exception, whose factory is called where it is thrown: two branches that throw the
     * same failure each build their own.
     */
    private static function buildsAFailure(Node\Name $class): bool
    {
        return str_contains($class->toString(), '\\Exceptions\\');
    }

    /**
     * Whether the function is an instance method of a class the container builds: one whose constructor hides a service
     * in a private or protected promoted parameter, and which is no attribute or PHPStan rule. A value object is made
     * with new and keeps its static Reflector calls.
     */
    private static function isInjectableInstanceMethod(FunctionLike $function): bool
    {
        if (! $function instanceof Stmt\ClassMethod || $function->isStatic()) {
            return false;
        }

        $class = $function->getAttribute('parent');

        if (! $class instanceof Stmt\Class_) {
            return false;
        }

        $constructor = $class->getMethod('__construct');

        if ($constructor === null || ! array_any($constructor->params, self::isHiddenService(...))) {
            return false;
        }

        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->toString() === 'Attribute') {
                    return false;
                }
            }
        }

        foreach ($class->implements as $contract) {
            if (str_starts_with($contract->toString(), 'PHPStan\\')) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether the constructor parameter is a service the class keeps to itself: promoted as private or protected and
     * typed by a class or interface other than Closure.
     */
    private static function isHiddenService(Node\Param $parameter): bool
    {
        $hidden = ($parameter->flags & (Stmt\Class_::MODIFIER_PRIVATE | Stmt\Class_::MODIFIER_PROTECTED)) !== 0;
        $type = $parameter->type instanceof Node\NullableType ? $parameter->type->type : $parameter->type;

        return $hidden && $type instanceof Node\Name && ! in_array($type->getLast(), self::HANDED_TYPES, true);
    }

    // ----------[ Tests ]----------

    /**
     * A function holds what a static factory gave it instead of asking for it again with the same arguments, and a class
     * the container builds takes the ReflectorFactory in its constructor instead of calling the Reflector statically
     *.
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
                    new FixtureCase('each planted shape is found and each look alike left alone', ['tests/Fixtures/StaticFactories/StaticFactoryUse.php'], [
                        [
                            'line' => 22,
                            'call' => 'App\Engine\Reflection\Reflector::of',
                            'reason' => 'injectable',
                        ],
                        [
                            'line' => 24,
                            'call' => 'App\Engine\Reflection\Reflector::of',
                            'reason' => 'injectable',
                        ],
                        [
                            'line' => 24,
                            'call' => 'App\Engine\Reflection\Reflector::of($this->name)',
                            'reason' => 'repeated',
                        ],
                    ]),
                ];
            }

            /**
             * The repeated advice.
             */
            private const string REPEATED_ADVICE = 'Hold the first answer in a variable and ask it again:';

            /**
             * The injectable advice.
             */
            private const string INJECTABLE_ADVICE = 'Take App\Engine\Reflection\Contracts\ReflectorFactory in the constructor and call make():';

            public function test_no_function_calls_one_static_factory_twice_with_the_same_arguments(): void
            {
                $this->assertNoResults(
                    $this->findings(StaticFactoryScan::REPEATED),
                    self::REPEATED_ADVICE,
                );
            }

            public function test_no_class_the_container_builds_calls_the_reflector_statically(): void
            {
                $this->assertNoResults(
                    $this->findings(StaticFactoryScan::INJECTABLE),
                    self::INJECTABLE_ADVICE,
                );
            }

            /**
             * @param  string  $reason
             * @return list<string>
             */
            private function findings(string $reason): array
            {
                $folders = [app_path(), ...DomainFileReader::domainCode()];

                $lines = [];

                foreach (CodeValidatorRegistry::findingsInFolders(
                    StaticFactoryScan::class,
                    $folders,
                ) as $path => $results) {
                    foreach ($results as $result) {
                        if ($result['reason'] === $reason) {
                            $lines[] = substr($path, strlen(base_path()) + 1).":{$result['line']} {$result['call']}";
                        }
                    }
                }

                return $lines;
            }
        };
    }
}
