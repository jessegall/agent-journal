<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every static call made inside an instance method of a class, with the class and method it is made in: what
 * ResolverDependenciesTest reads to find a resolver that makes another resolver instead of having it injected.
 *
 * @implements FileScan<array{line: int, class: string, method: string, calledClass: string, calledMethod: string}>
 */
final readonly class ResolverStaticCallScan implements FileScan
{
    public function key(): string
    {
        return 'resolver-static-calls-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $findings = [];

        foreach (new NodeFinder()->findInstanceOf($file->statements, Class_::class) as $class) {
            $findings = [...$findings, ...self::callsIn($class)];
        }

        return $findings;
    }

    /**
     * @return list<array{line: int, class: string, method: string, calledClass: string, calledMethod: string}>
     */
    private static function callsIn(Class_ $class): array
    {
        $className = (string) $class->namespacedName?->toString();
        $calls = [];

        foreach ($class->getMethods() as $method) {
            if (! $method->isStatic()) {
                $calls = [...$calls, ...self::callsInMethod($className, $method)];
            }
        }

        return $calls;
    }

    /**
     * @return list<array{line: int, class: string, method: string, calledClass: string, calledMethod: string}>
     */
    private static function callsInMethod(string $className, ClassMethod $method): array
    {
        $calls = new NodeFinder()->findInstanceOf($method->stmts ?? [], StaticCall::class);
        $named = array_filter($calls, self::isNamedCall(...));
        $methodName = $method->name->toString();

        return array_values(array_map(
            static fn (StaticCall $call) => self::findingOf($call, $className, $methodName),
            $named,
        ));
    }

    private static function isNamedCall(StaticCall $call): bool
    {
        return $call->class instanceof Name && $call->name instanceof Identifier;
    }

    /**
     * @return array{line: int, class: string, method: string, calledClass: string, calledMethod: string}
     */
    private static function findingOf(StaticCall $call, string $className, string $methodName): array
    {
        $calledClass = $call->class instanceof Name ? $call->class->toString() : '';
        $calledMethod = $call->name instanceof Identifier ? $call->name->toString() : '';

        return [
            'line' => $call->getStartLine(),
            'class' => $className,
            'method' => $methodName,
            'calledClass' => $calledClass,
            'calledMethod' => $calledMethod,
        ];
    }
}
