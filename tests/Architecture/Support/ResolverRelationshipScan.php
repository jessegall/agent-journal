<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/** @implements FileScan<string> */
final readonly class ResolverRelationshipScan implements FileScan
{
    public function key(): string
    {
        return 'resolver-relationship-'.sha1_file(__DIR__.'/ResolverRelationshipLayout.php')
            .sha1_file(__DIR__.'/ResolverRelationshipRead.php');
    }

    public function resultsIn(ParsedFile $file): array
    {
        if (ResolverRelationshipLayout::loaded($file) === $file->code) {
            return [];
        }

        return ['Load the single relationship on the resolver and read the related property.'];
    }
}
