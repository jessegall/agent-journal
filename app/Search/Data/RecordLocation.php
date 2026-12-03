<?php

declare(strict_types=1);

namespace App\Search\Data;

use App\Search\Exceptions\SearchValueInvalid;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * One excerpt inside a record: an id its owner never changes, such as a log entry's id, and the label the user
 * reads, such as Run 2, line 7. A mutable offset is never a location id.
 */
final class RecordLocation extends Data
{
    public const int ID_BYTE_LIMIT = 64;

    public const int LABEL_CHARACTER_LIMIT = 80;

    /**
     * @throws SearchValueInvalid
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $label,
    ) {
        if (trim($id) === '') {
            throw SearchValueInvalid::blank('location id');
        }

        if (strlen($id) > self::ID_BYTE_LIMIT) {
            throw SearchValueInvalid::tooLong('location id', self::ID_BYTE_LIMIT);
        }

        if (trim($label) === '') {
            throw SearchValueInvalid::blank('location label');
        }

        if (mb_strlen($label) > self::LABEL_CHARACTER_LIMIT) {
            throw SearchValueInvalid::tooLong('location label', self::LABEL_CHARACTER_LIMIT);
        }
    }
}
