<?php

declare(strict_types=1);

namespace Domain\Books\Http;

use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\RecordNameData;
use App\Http\Pages\Contracts\RecordNameSource;
use Domain\Books\Models\BookPage;
use Override;

/**
 * Names a page of a book in a text by its title, as it has no number of its own.
 */
final readonly class BookPageNameSource implements RecordNameSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function nameOf(RootModel $record): Option
    {
        if (! $record instanceof BookPage) {
            return new None();
        }

        return new Some(RecordNameData::linked($record->title, $record->address()));
    }
}
