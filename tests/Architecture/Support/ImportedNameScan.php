<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Stmt\Use_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Each class a file imports, as the name it is used by and its full name joined by a bar, so a name written in a doc
 * comment can be read as the class it stands for.
 *
 * @implements FileScan<string>
 */
final readonly class ImportedNameScan implements FileScan
{
    public function key(): string
    {
        return 'imported-names-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $imported = [];

        foreach (new NodeFinder()->findInstanceOf($file->statements, Use_::class) as $use) {
            if ($use->type !== Use_::TYPE_NORMAL) {
                continue;
            }

            foreach ($use->uses as $item) {
                $imported[] = $item->getAlias()->toString().'|'.$item->name->toString();
            }
        }

        return $imported;
    }
}
