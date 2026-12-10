<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * What a create command made: its id, the number users call it by, and whether it is a document or a report.
 *
 * @deprecated
 */
final class CreatedRecord extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $number,
        public readonly string $type,
        public readonly int $revision = 1,
    ) {}

    /**
     * How users name it: doc 12 or report 3.
     */
    public function label(): string
    {
        return "{$this->type} {$this->number}";
    }
}
