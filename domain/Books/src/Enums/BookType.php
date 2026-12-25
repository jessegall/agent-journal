<?php

declare(strict_types=1);

namespace Domain\Books\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a book is made for, which gives it the chapters it starts with.
 */
enum BookType: string
{
    use ComparesSelf;

    case FunctionalDesign = 'functional_design';

    case Manual = 'manual';

    case Research = 'research';

    case Empty = 'empty';

    /**
     * The titles of the chapters a new book of the type starts with; none for an empty one.
     *
     * @return list<string>
     */
    public function chapterTitles(): array
    {
        return match ($this) {
            self::FunctionalDesign => [
                __('books.type.functional_design.chapters.who'),
                __('books.type.functional_design.chapters.what'),
                __('books.type.functional_design.chapters.rules'),
                __('books.type.functional_design.chapters.stored'),
                __('books.type.functional_design.chapters.costs'),
                __('books.type.functional_design.chapters.questions'),
            ],
            self::Manual => [
                __('books.type.manual.chapters.start'),
                __('books.type.manual.chapters.daily'),
                __('books.type.manual.chapters.trouble'),
                __('books.type.manual.chapters.who'),
            ],
            self::Research => [
                __('books.type.research.chapters.question'),
                __('books.type.research.chapters.looked'),
                __('books.type.research.chapters.found'),
                __('books.type.research.chapters.now'),
                __('books.type.research.chapters.sources'),
            ],
            self::Empty => [],
        };
    }
}
