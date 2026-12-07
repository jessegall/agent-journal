<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Support\Reads\Exceptions\TextVersionUnavailable;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentRevision;
use PhpOption\Option;

final readonly class DocumentRevisionReader
{
    public static function current(Document $document): DocumentRevision
    {
        $document->assertHasCurrentRevision();

        return $document->currentRevision;
    }

    public static function published(Document $document, string|null $version = null): DocumentRevision
    {
        if (! self::isValidVersion($version)) {
            throw TextVersionUnavailable::named($version);
        }

        $found = self::findPublished($document, $version);
        $missing = TextVersionUnavailable::named($version ?? 'current');

        return $found->getOrThrow($missing);
    }

    /** @return Option<DocumentRevision> */
    private static function findPublished(Document $document, string|null $version = null): Option
    {
        if ($version === null) {
            return Option::fromValue($document->currentPublishedRevision);
        }

        return $document->publishedRevisionAt((int) $version);
    }

    /** @phpstan-assert-if-false !=null $version */
    private static function isValidVersion(string|null $version = null): bool
    {
        return ! ($version !== null && ! ctype_digit($version));
    }
}
