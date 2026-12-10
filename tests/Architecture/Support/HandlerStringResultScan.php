<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * Finds the command handlers whose handle() answers with a string, declared as its return type or as the last type
 * of the Generator it returns.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class HandlerStringResultScan extends ArchitectureValidator
{
    public const string FAULT = 'handle() answers with a string: return the record it made or resolved';

    private const string GENERATOR_RESULT = '/@return\s+Generator<.*,\s*string>\s*$/m';

    public function key(): string
    {
        return 'handler-string-answer-1';
    }

    /**
     * @return list<string>
     */
    public function collect(ParsedFile $file): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $handle = $class->getMethod('handle');
            $name = $class->name?->toString() ?? '';

            if (str_ends_with($name, 'Handler') && $handle instanceof ClassMethod && self::returnsString($handle)) {
                $found[] = self::FAULT;
            }
        }

        return $found;
    }

    private static function returnsString(ClassMethod $handle): bool
    {
        $type = $handle->returnType;

        if ($type instanceof Identifier) {
            return $type->toLowerString() === 'string';
        }

        $comment = $handle->getDocComment()?->getText() ?? '';

        return $type instanceof Name && $type->getLast() === 'Generator' && self::regexMatch(self::GENERATOR_RESULT, $comment) === 1;
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a string result is found and a record result passes', ['tests/Fixtures/HandlerRecordResults'], ['handle() answers with a string: return the record it made or resolved', 'handle() answers with a string: return the record it made or resolved']), new FixtureCase('no handler gives a string result', ['tests/Fixtures/HandlerRecordResults'], ['handle() answers with a string: return the record it made or resolved', 'handle() answers with a string: return the record it made or resolved'])];
    }
}
