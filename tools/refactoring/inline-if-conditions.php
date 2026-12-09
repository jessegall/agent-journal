<?php

declare(strict_types=1);

use Tests\Architecture\Support\SingleUseIfConditionScan;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\RefactoringTool;
use Tools\Refactoring\SourceEdit;

require __DIR__.'/../../vendor/autoload.php';

/**
 * Fixes what SingleUseIfConditionTest finds.
 *
 * Folds a variable that holds one condition, read only by the if below it, into that if, and removes its line.
 */
final class IfConditionInliner extends RefactoringTool
{
    protected function editsOf(ParsedFile $file): array
    {
        $edits = [];

        foreach (new SingleUseIfConditionScan()->resultsIn($file) as $fold) {
            $edits[] = SourceEdit::between($fold['assignmentStart'], $fold['ifStart'], '');
            $edits[] = SourceEdit::between($fold['conditionStart'], $fold['conditionEnd'], $fold['condition']);
        }

        return $edits;
    }
}

exit(new IfConditionInliner()->run($argv));
