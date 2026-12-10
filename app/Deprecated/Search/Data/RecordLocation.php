<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * One excerpt inside a record: an id its owner never changes, such as a log entry's id, and the label the user
 * reads, such as Run 2, line 7. A mutable offset is never a location id.
 *
 * @deprecated
 */
final class RecordLocation extends Data
{
    public const int LABEL_CHARACTER_LIMIT = 80;

    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Max(self::LABEL_CHARACTER_LIMIT)]
        public readonly string $label,
    ) {}
}
