<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Data\TextWordsOfferData;

/**
 * A button a domain adds beside Comment for words someone chose in the text of a record: in the toolbar of a text that is
 * written there, and under the words of one that is only read.
 */
interface TextWordsOffer
{
    /**
     * What the button needs on the text of the record; none when it has nothing to offer there.
     *
     * @param  RecordReference  $record
     * @return Option<TextWordsOfferData>
     */
    public function offerOn(RecordReference $record): Option;
}
