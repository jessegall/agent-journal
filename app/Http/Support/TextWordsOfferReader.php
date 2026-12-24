<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Records\RecordReference;
use App\Http\Data\TextWordsOfferData;
use App\Http\Pages\Contracts\TextWordsOffer;

/**
 * Reads what the domains offer for words chosen in a text.
 */
final readonly class TextWordsOfferReader
{
    public function __construct(private Journal $journal) {}

    /**
     * What each domain offers on the text of the record.
     *
     * @param  RecordReference  $record
     * @return list<TextWordsOfferData>
     */
    public function offersOn(RecordReference $record): array
    {
        $offers = [];

        foreach ($this->journal->extensions()->implementing(TextWordsOffer::class)->make() as $source) {
            array_push($offers, ...$source->offerOn($record));
        }

        return $offers;
    }
}
