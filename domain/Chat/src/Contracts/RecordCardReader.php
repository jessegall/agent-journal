<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\RecordReference;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Support\SeenRecordCardReader;
use Illuminate\Container\Attributes\Bind;

/**
 * Reads the cards of records for a page outside a chat, only those of the records the viewer may see.
 */
#[Bind(SeenRecordCardReader::class)]
interface RecordCardReader
{
    /**
     * The most references read at once; those after it are left out.
     */
    public const int RECORD_LIMIT = 50;

    /**
     * The cards in the order of the references; a record that is gone, unseen or without a card for pages has none.
     *
     * @param  list<RecordReference>  $records
     * @param  Actor  $viewer
     * @return list<RecordCardData>
     */
    public function read(array $records, Actor $viewer): array;

    /**
     * The broadcasts after which the page reads the cards again.
     *
     * @param  list<RecordReference>  $records
     * @return list<string>
     */
    public function eventsOf(array $records): array;
}
