<?php

declare(strict_types=1);

namespace Domain\Books\Http\Requests;

use App\Http\Requests\Concerns\HoldsSearchedWords;
use App\Http\Requests\WrittenTextRequest;
use Domain\Books\Models\Book;
use Domain\Books\Models\BookPage;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of a page about one page of a book.
 */
#[Scoped]
class BookPageRequest extends WrittenTextRequest
{
    use HoldsSearchedWords;

    /**
     * The page the address names; not found when the book does not have it.
     */
    #[Override]
    public function record(): BookPage
    {
        return once(fn (): BookPage => $this->book()->getPage($this->recordId()));
    }

    /**
     * The book the address names; not found when it does not exist.
     */
    public function book(): Book
    {
        return once(fn (): Book => Book::reachableQuery()->findOrFail((string) $this->route('book')));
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
