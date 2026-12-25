<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\Option;
use Domain\Books\Enums\BookPageScope;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * What to read of a page of a book.
 */
final class ReadBookPageData extends CommandData
{
    /**
     * @param  Option<int>  $revision  the number of the revision to read; the newest when left out
     * @param  BookPageScope  $scope
     */
    public function __construct(
        #[Min(1)]
        public readonly Option $revision,
        public readonly BookPageScope $scope = BookPageScope::Whole,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  int|Option<int>|null  $revision
     * @param  BookPageScope  $scope
     * @return static
     */
    public static function new(
        int|Option|null $revision = null,
        BookPageScope $scope = BookPageScope::Whole,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
