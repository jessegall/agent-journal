<?php

declare(strict_types=1);

namespace Domain\Books\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Books\Models\Book;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of a page about one book.
 */
#[Scoped]
class BookRequest extends RecordRequest
{
    /**
     * The book the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): Book
    {
        return once(fn (): Book => Book::reachableQuery()->findOrFail($this->recordId()));
    }

    /**
     * The route value that holds the id of the book.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'book';
    }
}
