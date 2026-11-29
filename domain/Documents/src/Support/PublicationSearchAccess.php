<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Search\Values\OpenAction;
use App\Search\Values\RecordLocation;
use App\Support\ReadToolSearchAccess;
use Domain\Documents\Values\PublicationLocation;

/**
 * Who may search a published text, a document or a report, through its read tool: a hit opens through that tool,
 * and an excerpt hit at the line and revision it was found in.
 */
abstract readonly class PublicationSearchAccess extends ReadToolSearchAccess
{
    public function openAction(string $recordId, RecordLocation|null $location): OpenAction
    {
        $excerpt = self::excerptAt($location);

        if ($excerpt === null) {
            return parent::openAction($recordId, $location);
        }

        return new OpenAction($this->readName(), [$this->idArgument() => $recordId, ...$excerpt->readArguments()]);
    }

    /**
     * An excerpt opens the page at the revision it was found in, when it names one.
     *
     * @return array<string, string>
     */
    public function pageQuery(RecordLocation|null $location): array
    {
        $revision = self::excerptAt($location)?->revision;

        if ($revision === null) {
            return [];
        }

        return ['revision' => (string) $revision];
    }

    /**
     * The excerpt the location names; none for no location or one that names no excerpt.
     */
    private static function excerptAt(RecordLocation|null $location): PublicationLocation|null
    {
        if ($location === null || ! PublicationLocation::isId($location->id)) {
            return null;
        }

        return PublicationLocation::fromId($location->id);
    }
}
