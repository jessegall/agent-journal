<?php

declare(strict_types=1);

use Tests\Architecture\Support\TrailingNullEdit;
use Tests\Architecture\Support\TrailingNullScan;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\RefactoringTool;

require __DIR__.'/../../vendor/autoload.php';

/**
 * Fixes what TrailingNullTest finds.
 *
 * Defaults nullable parameters first, then omits redundant nulls from callers across the given paths.
 * Run with --apply --declarations before --apply when the callee and the caller both need an edit.
 */
final class TrailingNullFixer extends RefactoringTool
{
    public function __construct(private readonly bool $declarationsOnly) {}

    protected function editsOf(ParsedFile $file): array
    {
        $scan = new TrailingNullScan();
        $findings = $this->declarationsOnly ? $scan->declarationsIn($file) : $scan->resultsIn($file);
        $edits = [];

        foreach ($findings as $finding) {
            $edit = TrailingNullEdit::editFor($finding);

            if ($edit !== null) {
                $edits[] = $edit;
            }
        }

        return $edits;
    }
}

exit(new TrailingNullFixer(in_array('--declarations', $argv, true))->run($argv));
