<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Options\Option;
use Domain\Books\Enums\BookPageStatus;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Optional;

/**
 * The changes to a page of a book; a field left out is not changed.
 */
final class UpdateBookPageData extends CommandData
{
    /**
     * @param  string|Optional  $title
     * @param  string|Optional  $body
     * @param  BookPageStatus|Optional  $status  left out, a page that gets a text is written
     * @param  int|Optional  $textVersion  the version of the text the changes were written on; left out by who read none
     */
    public function __construct(
        #[Trimmed]
        #[Filled, Max(200)]
        public readonly string|Optional $title = new Optional(),
        #[Present]
        public readonly string|Optional $body = new Optional(),
        public readonly BookPageStatus|Optional $status = new Optional(),
        public readonly int|Optional $textVersion = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(
        string|Optional $title = new Optional(),
        string|Optional $body = new Optional(),
        BookPageStatus|Optional $status = new Optional(),
        int|Optional $textVersion = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * How far the page is after the changes; the given status when they do not say so.
     */
    public function statusAfter(BookPageStatus $status): BookPageStatus
    {
        if ($this->status instanceof BookPageStatus) {
            return $this->status;
        }

        if (is_string($this->body)) {
            return BookPageStatus::ofBody(Option::fromValue($this->body));
        }

        return $status;
    }
}
