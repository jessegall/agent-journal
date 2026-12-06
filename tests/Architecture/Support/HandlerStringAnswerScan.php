<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds the command handlers whose handle() answers with a string, declared as its return type or as the last type
 * of the Generator it returns.
 *
 * @implements FileScan<string>
 */
final readonly class HandlerStringAnswerScan implements FileScan
{
    public const string FAULT = 'handle() answers with a string: return the record it made or resolved';

    private const string GENERATOR_ANSWER = '/@return\s+Generator<.*,\s*string>\s*$/m';

    public function key(): string
    {
        return 'handler-string-answer-1';
    }

    /**
     * @return list<string>
     */
    public function resultsIn(ParsedFile $file): array
    {
        $found = [];

        foreach (new NodeFinder()->findInstanceOf($file->statements, Class_::class) as $class) {
            $handle = $class->getMethod('handle');
            $name = $class->name?->toString() ?? '';

            if (str_ends_with($name, 'Handler') && $handle instanceof ClassMethod && self::answersWithString($handle)) {
                $found[] = self::FAULT;
            }
        }

        return $found;
    }

    private static function answersWithString(ClassMethod $handle): bool
    {
        $type = $handle->returnType;

        if ($type instanceof Identifier) {
            return $type->toLowerString() === 'string';
        }

        $comment = $handle->getDocComment()?->getText() ?? '';

        return $type instanceof Name && $type->getLast() === 'Generator' && preg_match(self::GENERATOR_ANSWER, $comment) === 1;
    }
}
