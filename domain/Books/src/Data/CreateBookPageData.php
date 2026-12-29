<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Casts\OptionCast;
use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Options\Option;
use Domain\Books\Enums\BookPageStatus;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\WithCast;

/**
 * What a new page of a book is made with.
 */
final class CreateBookPageData extends CommandData
{
    /**
     * @param  string  $title
     * @param  Option<string>  $body  its text in Markdown; none for a page that is only planned
     * @param  Option<BookPageStatus>  $status  none for written when it has a text, and planned when it has none
     */
    public function __construct(
        #[Trimmed]
        #[Max(200)]
        public readonly string $title,
        public readonly Option $body,
        #[WithCast(OptionCast::class, BookPageStatus::class)]
        public readonly Option $status,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $title
     * @param  string|Option<string>|null  $body
     * @param  BookPageStatus|Option<BookPageStatus>|null  $status
     * @return static
     */
    public static function new(
        string $title,
        string|Option|null $body = null,
        BookPageStatus|Option|null $status = null,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * What a column of the page gets: the value as it is given, and for its status how far the text says it is when the
     * writer does not.
     */
    public function columnValue(mixed $value, string $property): mixed
    {
        if ($property === 'status') {
            return $this->status->getOrElse(BookPageStatus::ofBody($this->body));
        }

        return $value;
    }
}
