<?php

declare(strict_types=1);

use Tests\Architecture\Support\IdOnlyReadScan;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\RefactoringTool;
use Tools\Refactoring\SourceEdit;

/**
 * Replaces each read of a command handler that is used only for its record's id, as IdOnlyReadsTest finds it, with
 * the command's id: the read goes, and each $record->id becomes $command-><bound name>.
 *
 *   php tools/refactoring/id-only-reads.php [--apply] app domain
 */

require __DIR__.'/../../vendor/autoload.php';

final class IdOnlyReadFixer extends RefactoringTool
{
    /**
     * @return list<SourceEdit>
     */
    protected function editsOf(ParsedFile $file): array
    {
        $edits = [];

        foreach (IdOnlyReadScan::readsIn($file) as $read) {
            $edits[] = SourceEdit::removingMember($file->code, $read['read']);

            foreach ($read['uses'] as $use) {
                $edits[] = SourceEdit::replacing($use, $read['id']);
            }
        }

        return $edits;
    }
}

exit(new IdOnlyReadFixer()->run($_SERVER['argv'] ?? []));
