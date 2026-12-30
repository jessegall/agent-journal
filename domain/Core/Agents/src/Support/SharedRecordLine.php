<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\States\HeldLine;
use Domain\Core\Agents\Messages\OutsideText;

/**
 * The line that says once that a record was shared with an agent or is its own from now on.
 */
final readonly class SharedRecordLine
{
    /**
     * The line about the record that came from the actor.
     *
     * @param  RecordTypeRegistry  $types
     * @param  ActorNameReader  $names
     * @param  string  $fromId
     * @param  string  $record
     * @param  string  $key  the words of the line
     * @return HeldLine
     */
    public static function of(
        RecordTypeRegistry $types,
        ActorNameReader $names,
        string $fromId,
        string $record,
        string $key,
    ): HeldLine {
        $reference = RecordReference::fromText($record);

        $text = __($key, [
            'name' => $names->nameOf($fromId),
            'record' => $record,
            'title' => OutsideText::nameOf(self::titleOf($types, $reference)),
        ]);

        return HeldLine::about($reference, $text);
    }

    /**
     * The words the record is found by; its reference for one that is gone meanwhile.
     */
    private static function titleOf(RecordTypeRegistry $types, RecordReference $record): string
    {
        foreach ($types->findRecord($record) as $found) {
            if ($found instanceof SearchableRecord) {
                return $found->searchHit()->title;
            }
        }

        return $record->toText();
    }
}
