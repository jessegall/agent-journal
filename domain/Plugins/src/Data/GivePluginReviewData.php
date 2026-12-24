<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The result of a review: its remarks, the most important first, and what it says of the whole.
 */
final class GivePluginReviewData extends CommandData
{
    /**
     * @param  string  $summary
     * @param  list<ReviewRemarkData>  $remarks
     */
    public function __construct(
        #[Filled, Max(2000)]
        public readonly string $summary,
        #[Max(100)]
        #[DataCollectionOf(ReviewRemarkData::class)]
        public readonly array $remarks = [],
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $summary
     * @param  list<ReviewRemarkData>  $remarks
     * @return static
     */
    public static function new(string $summary, array $remarks = []): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
