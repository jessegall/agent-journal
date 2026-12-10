<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * @extends ArchitectureValidator<array{class: string, parent: string, methods: list<array{name: string, line: int, protected: bool}>}>
 */
final readonly class TestClassMethodScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'test-class-methods';
    }

    public function collect(ParsedFile $file): array
    {
        $classes = NodeIndex::findInstanceOf($file->statements, Class_::class);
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
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('method collisions are reported without loading the test class', ['tests/Fixtures/TestMethods/NoteCase.php'], [['class' => 'Tests\Fixtures\TestMethods\BaseNoteCase', 'parent' => 'Illuminate\Foundation\Testing\TestCase', 'methods' => []], ['class' => 'Tests\Fixtures\TestMethods\NoteCase', 'parent' => 'Tests\Fixtures\TestMethods\BaseNoteCase', 'methods' => [['name' => 'post', 'line' => 13, 'protected' => false], ['name' => 'AssertSame', 'line' => 15, 'protected' => true], ['name' => 'setUp', 'line' => 17, 'protected' => true], ['name' => 'postNote', 'line' => 19, 'protected' => false]]]])];
    }
}
