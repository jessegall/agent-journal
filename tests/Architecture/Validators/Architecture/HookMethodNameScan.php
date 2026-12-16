<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use Override;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The hook methods whose name is not on followed by the exact name of the input they take: a method that takes one
 * input of App\Agents\Inputs, the method name an input gives, and the state method an input calls, each as
 * line and the name it should have.
 *
 * @extends CodeValidator<array{line: int, name: string, expected: string}>
 */
final readonly class HookMethodNameScan extends CodeValidator
{
    /**
     * The inputs.
     */
    private const string INPUTS = 'App\\Agents\\Inputs\\';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'hook-method-names-1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $type) {
            $className = $type->namespacedName?->toString() ?? '';

            foreach ($type->getMethods() as $method) {
                $found = [
                    ...$found,
                    ...self::takenInputOf($method),
                    ...self::namedByInput($method, $className),
                ];
            }
        }

        return $found;
    }

    /**
     * A method that takes one input is named on and that input.
     *
     * @param  ClassMethod  $method
     * @return list<array{line: int, name: string, expected: string}>
     */
    private static function takenInputOf(ClassMethod $method): array
    {
        $parameter = $method->params[0] ?? null;

        $isHook = count($method->params) === 1 && $parameter !== null && $parameter->type instanceof Name
            && str_starts_with($parameter->type->toString(), self::INPUTS) && str_starts_with($method->name->toString(), 'on');

        if (! $isHook) {
            return [];
        }

        $expected = 'on'.$parameter->type->getLast();

        if ($method->name->toString() === $expected) {
            return [];
        }

        return [
            [
                'line' => $method->getStartLine(),
                'name' => $method->name->toString(),
                'expected' => $expected,
            ],
        ];
    }

    /**
     * An input names, and calls, the state method that is on and its own name.
     *
     * @param  ClassMethod  $method
     * @param  string  $className
     * @return list<array{line: int, name: string, expected: string}>
     */
    private static function namedByInput(ClassMethod $method, string $className): array
    {
        if (! str_starts_with($className, self::INPUTS) || str_contains(substr($className, strlen(self::INPUTS)), '\\')) {
            return [];
        }

        $expected = 'on'.substr($className, strrpos($className, '\\') + 1);
        $names = [];

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], Return_::class) as $return) {
            if ($method->name->toString() === 'methodName' && $return->expr instanceof String_) {
                $names[] = [
                    $return->getStartLine(),
                    $return->expr->value,
                ];
            }
        }

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], MethodCall::class) as $call) {
            if ($method->name->toString() === 'answerBy' && $call->name instanceof Identifier) {
                $names[] = [
                    $call->getStartLine(),
                    $call->name->toString(),
                ];
            }
        }

        return array_values(array_map(
            fn (array $named) => [
                'line' => $named[0],
                'name' => $named[1],
                'expected' => $expected,
            ],
            array_filter($names, fn (array $named) => $named[1] !== $expected),
        ));
    }

    // ----------[ Tests ]----------

    /**
     * Every hook method of a state is named on and the exact name of the input it takes, onSessionStarted for
     * SessionStarted, and every input names and calls that same method.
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
                    new FixtureCase('every hook method is named after its input', ['tests/Fixtures/HookMethodNames'], [[
                        'line' => 17,
                        'name' => 'onCompaction',
                        'expected' => 'onContextCompacted',
                    ]]),
                    new FixtureCase('a hook method named otherwise is found', ['tests/Fixtures/HookMethodNames'], [[
                        'line' => 17,
                        'name' => 'onCompaction',
                        'expected' => 'onContextCompacted',
                    ]]),
                ];
            }

            /**
             * The how to fix.
             */
            private const string HOW_TO_FIX = "Name each hook method on and the input it takes:\n";

            /**
             * The fixtures.
             */
            private const string FIXTURES = 'tests/Fixtures/HookMethodNames';

            public function test_every_hook_method_is_named_after_its_input(): void
            {
                $this->assertNoResults($this->misnamedIn([
                    app_path(),
                    ...DomainFileReader::domainCode(),
                ]), self::HOW_TO_FIX);
            }

            public function test_a_hook_method_named_otherwise_is_found(): void
            {
                $this->assertSame(
                    [
                        self::FIXTURES.'/MisnamedState.php:17:onCompaction:onContextCompacted',
                    ],
                    $this->misnamedIn([base_path(self::FIXTURES)]),
                );
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function misnamedIn(array $folders): array
            {
                $misnamed = [];

                foreach (CodeValidatorRegistry::findingsInFolders(HookMethodNameScan::class, $folders) as $path => $names) {
                    foreach ($names as $name) {
                        $misnamed[] = sprintf(
                            '%s:%d:%s:%s',
                            substr($path, strlen(base_path()) + 1),
                            $name['line'],
                            $name['name'],
                            $name['expected'],
                        );
                    }
                }

                return $misnamed;
            }
        };
    }
}
