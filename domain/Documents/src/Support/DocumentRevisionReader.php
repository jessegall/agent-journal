<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Support\Reads\Exceptions\TextVersionUnavailable;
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
        if ($version === null) {
            return $document->revisions()->whereKey($document->current_revision_id)->closed()
                ->firstOr(TextVersionUnavailable::throwing()->named('current'));
        }

        if (! ctype_digit($version)) {
            throw TextVersionUnavailable::named($version);
        }

        return $document->revisions()->numbered((int) $version)->closed()
            ->firstOr(TextVersionUnavailable::throwing()->named($version));
    }
}
