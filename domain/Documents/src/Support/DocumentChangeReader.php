<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Records\Contracts\ChangeSource;
use Carbon\CarbonImmutable;
use Domain\Documents\Models\Document;

/**
 * The documents made or changed in a window, each with the title of the revision it shows now.
 */
final readonly class DocumentChangeReader implements ChangeSource
{
    public const int CHANGE_LIMIT = 200;

    public const string UNPUBLISHED = 'A document with no published revision yet';

    public function changesBetween(CarbonImmutable $from, CarbonImmutable $until): array
    {
        $documents = Document::findChangedBetween($from, $until, self::CHANGE_LIMIT);
        $documents->load('currentRevision');
        $changes = [];

        foreach ($documents as $document) {
            $reference = "doc {$document->number}";
            $title = $document->currentRevision === null ? self::UNPUBLISHED : $document->currentRevision->title;
            $changes[] = $document->changeSince($from, $reference, $title);
        }

        return $changes;
    }
}
