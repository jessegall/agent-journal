<?php

declare(strict_types=1);

namespace Domain\Books\Http\Requests;

use App\Http\Requests\Concerns\HoldsSearchedWords;
use App\Http\Requests\WrittenTextRequest;
use Domain\Books\Http\Support\DeletedEntryReader;
use Domain\Books\Models\Book;
use Domain\Books\Models\BookPage;
use Illuminate\Container\Attributes\Scoped;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The request of a page about books: the book its address names, and the page of that book.
 */
#[Scoped]
class BookRequest extends WrittenTextRequest
{
    use HoldsSearchedWords;

    /**
     * The page the address names, also when it is deleted; not found when the book never had it.
     */
    #[Override]
    public function record(): BookPage
    {
        return once(fn (): BookPage => $this->book()
            ->pageWithDeleted($this->recordId())
            ->getOrThrow(new NotFoundHttpException()));
    }

    /**
     * The book the address names; not found when it does not exist.
     */
    public function book(): Book
    {
        return once(fn (): Book => Book::reachableQuery()->findOrFail($this->bookId()));
    }

    /**
     * The id of the book, as the address names it.
     */
    public function bookId(): string
    {
        return (string) $this->route('book');
    }

    /**
     * The page of the list of deleted entries the address names; the first when it names none.
     */
    public function deletedPage(): int
    {
        return $this->integer(DeletedEntryReader::PAGE_NAME, 1);
    }

    /**
     * The route value that holds the id of the page.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'page';
    }
}
