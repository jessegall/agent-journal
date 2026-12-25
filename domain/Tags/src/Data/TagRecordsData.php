<?php

declare(strict_types=1);

namespace Domain\Tags\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Domain\Tags\Models\Tag;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * Which records get a tag, and its name.
 */
final class TagRecordsData extends CommandData
{
    /**
     * @param  list<string>  $records  each written type:id
     * @param  string  $name
     */
    public function __construct(
        #[Min(1)]
        #[Max(Tag::RECORDS_AT_ONCE)]
        public readonly array $records,
        #[Trimmed]
        #[Max(Tag::NAME_LIMIT)]
        public readonly string $name,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  list<string>  $records
     * @param  string  $name
     * @return static
     */
    public static function new(array $records, string $name): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
