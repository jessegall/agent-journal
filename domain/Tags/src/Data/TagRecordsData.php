<?php

declare(strict_types=1);

namespace Domain\Tags\Data;

use App\Engine\Data\CommandData;
use Domain\Tags\Models\Tag;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * Which records get which tags.
 */
final class TagRecordsData extends CommandData
{
    /**
     * @param  list<string>  $records  each written type:id
     * @param  list<string>  $names
     * @param  bool  $isNew  whether a name close to that of a tag is meant as another subject
     */
    public function __construct(
        #[Min(1), Max(Tag::TAGGED_RECORD_LIMIT)]
        public readonly array $records,
        #[Min(1), Max(Tag::RECORD_TAG_LIMIT)]
        public readonly array $names,
        public readonly bool $isNew = false,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  list<string>  $records
     * @param  list<string>  $names
     * @param  bool  $isNew
     * @return static
     */
    public static function new(array $records, array $names, bool $isNew = false): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
