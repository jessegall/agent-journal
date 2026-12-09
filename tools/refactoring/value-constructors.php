<?php

declare(strict_types=1);

use Tests\Architecture\Support\ValueConstructorScan;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\RefactoringTool;

require __DIR__.'/../../vendor/autoload.php';

/**
 * Lists what ValueConstructorsTest finds: each method outside a value class that builds the value class it returns. Each is
 * moved by hand onto its value class, as a named constructor or, for a change of a value, an instance method.
 *
 *   php tools/refactoring/value-constructors.php app domain/Chat/src (each domain's src folder)
 */
final class ValueConstructorLister extends RefactoringTool
{
    protected function editsOf(ParsedFile $file): array
    {
        foreach (new ValueConstructorScan()->resultsIn($file) as $finding) {
            $this->leaveForHand($file, $finding);
        }

        return [];
    }
}

exit(new ValueConstructorLister()->run($argv));
