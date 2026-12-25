<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Data\JournalData;
use App\Enums\Icon;
use Domain\Books\Enums\BookType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a new book can start from, on a card: its name with a line, and the chapters that come with it.
 */
#[TypeScript]
final class BookTypeData extends JournalData
{
    /**
     * @param  BookType  $type
     * @param  string  $title
     * @param  string  $line
     * @param  Icon  $icon
     * @param  string  $href  the page that makes a book of the type
     * @param  list<string>  $chapters
     */
    public function __construct(
        public readonly BookType $type,
        public readonly string $title,
        public readonly string $line,
        public readonly Icon $icon,
        public readonly string $href,
        public readonly array $chapters,
    ) {}

    /**
     * The card of each type, in their order.
     *
     * @return list<self>
     */
    public static function ofAll(): array
    {
        return array_values(self::collect(BookType::cases()));
    }

    /**
     * The card of the type.
     */
    public static function fromBookType(BookType $type): self
    {
        $href = route('books.new', $type->value);

        return self::from([
            'type' => $type,
            'title' => $type->title(),
            'line' => $type->line(),
            'icon' => $type->icon(),
            'href' => $href,
            'chapters' => $type->chapterTitles(),
        ]);
    }
}
