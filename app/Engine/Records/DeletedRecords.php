<?php

declare(strict_types=1);

namespace App\Engine\Records;

use App\Engine\Records\Events\RecordDeletedEvent;
use App\Engine\Records\Events\RecordsDeletedEvent;

/**
 * Names the records an event of a deletion is about, be it one or several.
 */
final readonly class DeletedRecords
{
    /**
     * The records that are gone.
     *
     * @param  RecordDeletedEvent|RecordsDeletedEvent  $event
     * @return list<RecordReference>
     */
    public static function of(RecordDeletedEvent|RecordsDeletedEvent $event): array
    {
        if ($event instanceof RecordDeletedEvent) {
            return [$event->deletedRecord()];
        }

        return $event->deletedRecords();
    }

    /**
     * Those records as text.
     *
     * @param  RecordDeletedEvent|RecordsDeletedEvent  $event
     * @return list<string>
     */
    public static function textsOf(RecordDeletedEvent|RecordsDeletedEvent $event): array
    {
        return array_map(static fn (RecordReference $record): string => $record->toText(), self::of($event));
    }
}
