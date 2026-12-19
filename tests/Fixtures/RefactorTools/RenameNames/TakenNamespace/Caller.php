<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameNames\TakenNamespace;

use Tests\Fixtures\RefactorTools\RenameNames\TakenNamespace\Other\Contracts;
use Tests\Fixtures\RefactorTools\RenameNames\TakenNamespace\Target\Contracts\SegmentReader;
use Tests\Fixtures\RefactorTools\RenameNames\TakenNamespace\Target\SegmentCache;

final class Caller
{
    /**
     * @return array<class-string, class-string>
     */
    public function bindings(): array
    {
        return [
            SegmentReader::class => SegmentCache::class,
            Contracts\Line::class => Contracts\Line::class,
        ];
    }
}
