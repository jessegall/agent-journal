<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Bus\Attributes\HandledBy;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/** @extends ArchitectureValidator<array{line: int, parent: string, handler: string|null}> */
final readonly class HandledByScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'handled-by-2';
    }

    public function collect(ParsedFile $file): array
    {
        $findings = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if ($class->isAbstract() || $class->extends === null) {
                continue;
            }

            $findings[] = [
                'line' => $class->getStartLine(),
                'parent' => $class->extends->toString(),
                'handler' => self::handlerName($class),
            ];
        }

        return $findings;
    }

    private static function handlerName(Class_ $class): string|null
    {
        $handlers = [];

        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->toString() === HandledBy::class) {
                    $handlers[] = $attribute->args[0]->value ?? null;
                }
            }
        }

        if (count($handlers) !== 1) {
            return null;
        }

        return self::className($handlers[0]);
    }

    private static function className(mixed $value): string|null
    {
        if ($value instanceof ClassConstFetch && $value->class instanceof Name
            && $value->name instanceof Identifier && $value->name->toLowerString() === 'class') {
            return $value->class->toString();
        }

        return null;
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a missing attribute or class is found', ['tests/Fixtures/HandledBy/Commands.php.fixture'], [['line' => 11, 'parent' => 'App\Bus\Command', 'handler' => null], ['line' => 13, 'parent' => 'App\Bus\Command', 'handler' => 'Tests\Fixtures\HandledBy\MissingHandler'], ['line' => 16, 'parent' => 'App\Bus\Command', 'handler' => 'stdClass']])];
    }
}
