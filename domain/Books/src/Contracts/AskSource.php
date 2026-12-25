<?php

declare(strict_types=1);

namespace Domain\Books\Contracts;

use App\Engine\Options\Option;
use Domain\Books\Data\AskData;
use Domain\Books\Models\Book;

/**
 * Says where the viewer of a book can ask its writer about it.
 */
interface AskSource
{
    /**
     * The chat to ask in; none when there is no chat with the writer.
     *
     * @param  Book  $book
     * @return Option<AskData>
     */
    public function askAbout(Book $book): Option;
}
