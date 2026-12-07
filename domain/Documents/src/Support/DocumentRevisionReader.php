<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentRevision;

final readonly class DocumentRevisionReader
{
    public static function current(Document $document): DocumentRevision
    {
        $document->assertHasCurrentRevision();

        return $document->currentRevision;
    }

    public static function published(Document $document, string|null $version): DocumentRevision
    {
        return $document->publishedRevisionAt($version);
    }
}
