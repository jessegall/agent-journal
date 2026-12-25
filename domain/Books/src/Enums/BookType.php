<?php

declare(strict_types=1);

namespace Domain\Books\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;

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
     * What the type is called where a book is made.
     */
    public function title(): string
    {
        return match ($this) {
            self::FunctionalDesign => __('books.type.functional_design.label'),
            self::Manual => __('books.type.manual.label'),
            self::Research => __('books.type.research.label'),
            self::Empty => __('books.type.empty.label'),
        };
    }

    /**
     * What a book of the type tells, in a few words.
     */
    public function line(): string
    {
        return match ($this) {
            self::FunctionalDesign => __('books.type.functional_design.line'),
            self::Manual => __('books.type.manual.line'),
            self::Research => __('books.type.research.line'),
            self::Empty => __('books.type.empty.line'),
        };
    }

    /**
     * The icon of the type.
     */
    public function icon(): Icon
    {
        return match ($this) {
            self::FunctionalDesign => Icon::Layers,
            self::Manual => Icon::Book,
            self::Research => Icon::Search,
            self::Empty => Icon::Page,
        };
    }

    /**
     * What the cover of a book of the type says above its title; none for one that started empty.
     *
     * @return Option<string>
     */
    public function label(): Option
    {
        return $this->is(self::Empty) ? new None() : new Some($this->title());
    }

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
