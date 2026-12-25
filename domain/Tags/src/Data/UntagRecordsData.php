<?php

declare(strict_types=1);

namespace Domain\Tags\Data;

use App\Engine\Data\CommandData;
use Domain\Tags\Models\Tag;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * Which records lose a tag.
 */
final class UntagRecordsData extends CommandData
{
    /**
     * @param  list<string>  $records  each written type:id
     */
    public function __construct(
        #[Min(1)]
        #[Max(Tag::RECORDS_AT_ONCE)]
        public readonly array $records,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  list<string>  $records
     * @return static
     */
    public static function new(array $records): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
