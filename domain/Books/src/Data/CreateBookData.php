<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Domains\Attributes\ChildValue;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Books\Enums\BookType;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new book is made with.
 */
final class CreateBookData extends CommandData
{
    /**
     * @param  string  $title
     * @param  Option<string>  $summary  what it is about; none for a book made without a line
     * @param  Option<string>  $project  the project it is about; none for the one its maker works in, if any. A book an
     *                                   agent writes is always about the project of that agent
     * @param  BookType  $type
     * @param  list<string>  $chapters  the titles of its chapters in their order; empty for those of its type
     * @param  Option<string>  $writer  the id of who writes it; none for whoever makes it
     */
    public function __construct(
        #[Trimmed]
        #[Max(200)]
        public readonly string $title,
        #[Max(400)]
        public readonly Option $summary,
        #[Max(191)]
        #[ChildValue]
        public readonly Option $project,
        public readonly BookType $type = BookType::Empty,
        #[Max(100)]
        #[ChildValue]
        public readonly array $chapters = [],
        #[Max(191)]
        #[ChildValue]
        public readonly Option $writer = new None(),
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $title
     * @param  string|Option<string>|null  $summary
     * @param  string|Option<string>|null  $project
     * @param  BookType  $type
     * @param  list<string>  $chapters
     * @param  string|Option<string>|null  $writer
     * @return static
     */
    public static function new(
        string $title,
        string|Option|null $summary = null,
        string|Option|null $project = null,
        BookType $type = BookType::Empty,
        array $chapters = [],
        string|Option|null $writer = null,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The titles of the chapters the book starts with: those given, those of its type, or one with the title of the book.
     *
     * @return list<string>
     */
    public function chapterTitles(): array
    {
        return match (true) {
            $this->chapters !== [] => $this->chapters,
            $this->startsEmpty() => [$this->title],
            default => $this->type->chapterTitles(),
        };
    }

    /**
     * Whether nobody says which chapters the book has, so it starts with one page.
     */
    public function startsEmpty(): bool
    {
        return $this->chapters === [] && $this->type->is(BookType::Empty);
    }
}
