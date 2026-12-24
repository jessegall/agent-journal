<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Extensions;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Pages\Contracts\TextWordsOffer;
use Domain\Tasks\Data\TextTaskOfferData;
use Override;

/**
 * Offers to make a task of words chosen in the text of a record.
 */
final readonly class TextTaskOffer implements TextWordsOffer
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function offerOn(RecordReference $record): Option
    {
        return new Some(TextTaskOfferData::onRecord($record));
    }
}
