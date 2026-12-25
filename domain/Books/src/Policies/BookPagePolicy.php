<?php

declare(strict_types=1);

namespace Domain\Books\Policies;

use App\Authorization\OwnedRecordPolicy;
use App\Engine\Domains\RootModel;
use Domain\Books\Models\BookPage;
use Override;

/**
 * A page belongs to the actor of its book, and goes to another one with that book.
 */
final readonly class BookPagePolicy extends OwnedRecordPolicy
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function wholeOf(RootModel $record): RootModel
    {
        if ($record instanceof BookPage) {
            return $record->book;
        }

        return parent::wholeOf($record);
    }
}
