<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use Tests\Architecture\Support\DirectFileAccess;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Writes the list of direct file access sites outside the Files area, as DirectFileAccessTest compares the code with it.
 */
final class DirectFileSites extends RefactorTool
{
    // ----------[ Steps ]----------

    protected function steps(): array
    {
        return [
            $this->writeList(...),
        ];
    }

    private function writeList(CodebaseTree $tree): void
    {
        $root = base_path();
        $list = $tree->textFile("{$root}/".DirectFileAccess::WAITING_LIST);

        $list->rewriteText(DirectFileAccess::across($root)->outsideTheFilesArea()->listText());
    }
}
