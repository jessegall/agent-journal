<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Books\Commands\DeleteBook\DeleteBookCommand;
use Domain\Books\Models\Book;

/**
 * What can be done with a book from its menu: delete it, after its reader saw how much goes with it.
 */
final class BookActionsData extends RecordActionsData
{
    /**
     * The actions of the book.
     */
    public static function fromBook(Book $book): self
    {
        return self::of([])->withDeleteAction(self::deletionOf($book));
    }

    /**
     * Deletes the book with every page of it, once its reader confirms it.
     */
    private static function deletionOf(Book $book): PageActionData
    {
        $question = __('books.actions.delete_question', ['title' => $book->title]);
        $line = trans_choice('books.actions.delete_line', $book->pages()->count());

        $delete = PageActionData::deleteThrough(
            DeleteBookCommand::class,
            $book->id,
            $question,
            __('books.actions.deleted'),
        );

        return $delete->named(__('books.actions.delete'))
            ->withConfirmLabel(__('core.frontend.words.delete'))
            ->withConfirmLine($line);
    }
}
