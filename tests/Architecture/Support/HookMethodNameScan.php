<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The hook methods whose name is not on followed by the exact name of the input they take: a method that takes one
 * input of App\Agents\Inputs, the method name an input gives, and the state method an input calls, each as
 * line and the name it should have.
 *
 * @implements FileScan<array{line: int, name: string, expected: string}>
 */
final readonly class HookMethodNameScan implements FileScan
{
    private const string INPUTS = 'App\\Agents\\Inputs\\';

    public function key(): string
    {
        return 'hook-method-names-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $finder = new NodeFinder();
        $found = [];

        foreach ($finder->findInstanceOf($file->statements, ClassLike::class) as $type) {
            $className = $type->namespacedName?->toString() ?? '';

            foreach ($type->getMethods() as $method) {
                $found = [...$found, ...self::takenInputOf($method), ...self::namedByInput($method, $className)];
            }
        }

        return $found;
    }

    /**
     * A method that takes one input is named on and that input.
     *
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

        return $method->name->toString() === $expected
            ? []
            : [['line' => $method->getStartLine(), 'name' => $method->name->toString(), 'expected' => $expected]];
    }

    /**
     * An input names, and calls, the state method that is on and its own name.
     *
     * @return list<array{line: int, name: string, expected: string}>
     */
    private static function namedByInput(ClassMethod $method, string $className): array
    {
        if (! str_starts_with($className, self::INPUTS) || str_contains(substr($className, strlen(self::INPUTS)), '\\')) {
            return [];
        }

        $expected = 'on'.substr($className, strrpos($className, '\\') + 1);
        $names = [];
        $finder = new NodeFinder();

        foreach ($finder->findInstanceOf($method->stmts ?? [], Return_::class) as $return) {
            if ($method->name->toString() === 'methodName' && $return->expr instanceof String_) {
                $names[] = [$return->getStartLine(), $return->expr->value];
            }
        }

        foreach ($finder->findInstanceOf($method->stmts ?? [], MethodCall::class) as $call) {
            if ($method->name->toString() === 'answerBy' && $call->name instanceof Identifier) {
                $names[] = [$call->getStartLine(), $call->name->toString()];
            }
        }

        return array_values(array_map(
            fn (array $named) => ['line' => $named[0], 'name' => $named[1], 'expected' => $expected],
            array_filter($names, fn (array $named) => $named[1] !== $expected),
        ));
    }
}
