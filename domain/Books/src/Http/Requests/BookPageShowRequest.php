<?php

declare(strict_types=1);

namespace Domain\Books\Http\Requests;

use Domain\Books\Models\BookPage;
use Illuminate\Container\Attributes\Scoped;

/**
 * The request of a page about one page of a book.
 */
#[Scoped]
final class BookPageShowRequest extends BookRequest
{
    /**
     * The page the address names; not found when the book does not have it.
     */
    public function page(): BookPage
    {
        return once(fn (): BookPage => $this->record()->getPage((string) $this->route('page')));
    }
}
