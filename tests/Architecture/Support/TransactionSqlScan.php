<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Scalar\String_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The string literals of a file that hold transaction or advisory lock SQL, each with its line and the words it holds.
 *
 * @implements FileScan<array{line: int, words: string}>
 */
final readonly class TransactionSqlScan implements FileScan
{
    private const string WORDS = '/\b(SET\s+TRANSACTION|SET\s+LOCAL|lock_timeout|statement_timeout|transaction_isolation|pg_advisory\w*|pg_try_advisory\w*)\b/i';

    public function key(): string
    {
        return 'transaction-sql-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $found = [];

        foreach (new NodeFinder()->find($file->statements, self::isText(...)) as $text) {
            if (preg_match_all(self::WORDS, self::textOf($text), $words) > 0) {
                $found[] = ['line' => $text->getStartLine(), 'words' => implode(', ', array_unique($words[1]))];
            }
        }

        return $found;
    }

    private static function isText(Node $node): bool
    {
        return $node instanceof String_ || $node instanceof InterpolatedStringPart;
    }

    private static function textOf(Node $text): string
    {
        return $text instanceof String_ ? $text->value : ($text instanceof InterpolatedStringPart ? $text->value : '');
    }
}
