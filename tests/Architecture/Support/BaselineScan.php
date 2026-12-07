<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Scalar\String_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every string in a file that names a baseline file, such as 'tests/Architecture/Support/x-baseline.json': a list of
 * known faults a test would let through. NoBaselineTest reads it.
 *
 * @implements FileScan<array{line: int, text: string}>
 */
final readonly class BaselineScan implements FileScan
{
    /**
     * A file name that holds the word, such as resolver-shape-baseline.json.
     */
    private const string BASELINE_FILE = '/baseline[^\/\s]*\.(json|txt)$/i';

    public function key(): string
    {
        return 'baselines-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $strings = new NodeFinder()->findInstanceOf($file->statements, String_::class);
        $found = [];

        foreach ($strings as $string) {
            if (preg_match(self::BASELINE_FILE, $string->value) === 1) {
                $found[] = ['line' => $string->getStartLine(), 'text' => $string->value];
            }
        }

        return $found;
    }
}
