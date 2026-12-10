<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * An abstract method of an abstract class that returns one of the project's enums: each subclass must say what it is
 * by picking from a closed list, at the very point meant to be extended.
 *
 * @extends ArchitectureValidator<array{line: int, fault: string}>
 */
final readonly class ClosedHookPointScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'closed-hook-points-2';
    }

    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassMethod::class) as $method) {
            if (! self::isHookPoint($method)) {
                continue;
            }

            foreach (NodeIndex::find(array_filter([$method->returnType]), self::isEnum(...)) as $type) {
                $results[] = ['line' => $type->getStartLine(), 'fault' => 'an abstract method returns an enum, a closed list: let each subclass say it itself'];
            }
        }

        return $results;
    }

    /**
     * Whether the method is one a subclass fills in.
     */
    private static function isHookPoint(ClassMethod $method): bool
    {
        return $method->getAttribute('parent') instanceof Class_ && $method->isAbstract();
    }

    private static function isEnum(Node $node): bool
    {
        return $node instanceof Node\Name\FullyQualified && str_contains($node->toString(), '\\Enums\\');
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('an abstract method returning an enum is listed and an interface parameter and a concrete method are not', ['tests/Fixtures/ClosedHookPoints', 'tests/Fixtures/ClosedHookPoints/NotePages.php'], [['line' => 9, 'fault' => 'an abstract method returns an enum, a closed list: let each subclass say it itself']])];
    }
}
