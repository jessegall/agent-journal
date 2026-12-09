<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every string in a file that names a baseline file, such as 'tests/Architecture/Support/x-baseline.json': a list of
 * known faults a test would let through. NoBaselineTest reads it.
 *
 * @extends ArchitectureValidator<array{line: int, text: string}>
 */
final readonly class BaselineScan extends ArchitectureValidator
{
    /**
     * A file name that holds the word, such as resolver-shape-baseline.json.
     */
    private const string BASELINE_FILE = '/baseline[^\/\s]*\.(json|txt)$/i';

    public function key(): string
    {
        return 'baselines-1';
    }

    public function collect(ParsedFile $file): array
    {
        $strings = NodeIndex::findInstanceOf($file->statements, String_::class);
        $found = [];

        foreach ($strings as $string) {
            if (self::regexMatch(self::BASELINE_FILE, $string->value) === 1) {
                $found[] = ['line' => $string->getStartLine(), 'text' => $string->value];
            }
        }

        return $found;
    }
}
