<?php

declare(strict_types=1);

namespace Domain\Tags\Data;

use App\Engine\Data\CommandData;
use Domain\Tags\Models\Tag;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * Which records lose which tags.
 */
final class UntagRecordsData extends CommandData
{
    /**
     * @param  list<string>  $records  each written type:id
     * @param  list<string>  $names
     */
    public function __construct(
        #[Min(1), Max(Tag::TAGGED_RECORD_LIMIT)]
        public readonly array $records,
        #[Min(1), Max(Tag::RECORD_TAG_LIMIT)]
        public readonly array $names,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  list<string>  $records
     * @param  list<string>  $names
     * @return static
     */
    public static function new(array $records, array $names): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
