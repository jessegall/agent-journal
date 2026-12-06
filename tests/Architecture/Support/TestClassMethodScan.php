<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Stmt\Class_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * @implements FileScan<array{class: string, parent: string, methods: list<array{name: string, line: int, protected: bool}>}>
 */
final readonly class TestClassMethodScan implements FileScan
{
    public function key(): string
    {
        return 'test-class-methods';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $finder = new NodeFinder();
        $classes = $finder->findInstanceOf($file->statements, Class_::class);
        $declarations = [];

        foreach ($classes as $class) {
            if ($class->namespacedName === null || $class->extends === null) {
                continue;
            }

            $declarations[] = [
                'class' => $class->namespacedName->toString(),
                'parent' => $class->extends->toString(),
                'methods' => $this->declaredMethodsOf($class),
            ];
        }

        return $declarations;
    }

    /**
     * @return list<array{name: string, line: int, protected: bool}>
     */
    private function declaredMethodsOf(Class_ $class): array
    {
        $methods = [];

        foreach ($class->getMethods() as $method) {
            if ($method->isPublic()) {
                continue;
            }

            $methods[] = [
                'name' => $method->name->toString(),
                'line' => $method->getStartLine(),
                'protected' => $method->isProtected(),
            ];
        }

        return $methods;
    }
}
