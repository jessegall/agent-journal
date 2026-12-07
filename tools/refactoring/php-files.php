<?php

declare(strict_types=1);

require_once __DIR__.'/../../vendor/autoload.php';

use Tools\Refactoring\RefactoringTool;

/*
 * The PHP files under the given files and folders, shared by the line-width scripts in this folder.
 */

/**
 * The PHP files under the given paths.
 *
 * @param  list<string>  $paths
 * @return list<string>
 */
function phpFiles(array $paths): array
{
    return RefactoringTool::phpFilesUnder($paths);
}
