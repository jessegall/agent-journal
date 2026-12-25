<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Enums\Icon;
use App\Http\Data\RecordReaderData;
use Domain\Books\Models\BookPage;

/**
 * A page of a book as a reader shows it, built from the model.
 */
final class BookPageReaderData extends RecordReaderData
{
    /**
     * The page with its text, under the title of its book.
     */
    public static function fromBookPage(BookPage $page): RecordReaderData
    {
        return self::titled($page->title)
            ->withIcon(Icon::Page)
            ->withMeta($page->book->title)
            ->withMarkdownBodyWhenSet($page->body);
    }
}
