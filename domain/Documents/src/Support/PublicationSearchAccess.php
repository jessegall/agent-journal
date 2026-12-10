<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Search\Data\OpenAction;
use App\Search\Data\RecordLocation;
use App\Search\ReadToolSearchAccess;
use Domain\Documents\Dtos\PublicationLocation;

/**
 * Who may search a published text, a document or a report, through its read tool: a hit opens through that tool,
 * and an excerpt hit at the line and revision it was found in.
 *
 * @deprecated
 */
abstract readonly class PublicationSearchAccess extends ReadToolSearchAccess
{
    public function openAction(string $recordId, RecordLocation|null $location = null): OpenAction
    {
        $excerpt = self::excerptAt($location);

        if ($excerpt === null) {
            return parent::openAction($recordId, $location);
        }

        return new OpenAction($this->readName(), [$this->idArgument() => $recordId, ...$excerpt->readArguments()]);
    }

    /**
     * An excerpt opens the revision it was found in, when it names one.
     */
    public function pagePath(RecordLocation|null $location = null): string
    {
        $revision = self::excerptAt($location)?->revision;

        if ($revision === null) {
            return '';
        }

        return "/revisions/{$revision}";
    }

    /**
     * The excerpt the location names; none for no location or one that names no excerpt.
     */
    private static function excerptAt(RecordLocation|null $location = null): PublicationLocation|null
    {
        if (self::hasNoPublicationLocation($location)) {
            return null;
        }

        return PublicationLocation::fromId($location->id);
    }

    /** @phpstan-assert-if-false !=null $location */
    private static function hasNoPublicationLocation(RecordLocation|null $location = null): bool
    {
        return $location === null || ! PublicationLocation::isId($location->id);
    }
}
