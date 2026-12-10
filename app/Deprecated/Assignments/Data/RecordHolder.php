<?php

declare(strict_types=1);

namespace App\Deprecated\Assignments\Data;

use App\Deprecated\Support\Assign\AssignmentHolder;
use App\Deprecated\Support\Assign\Data\AssignmentData;
use App\Deprecated\Support\Data\RecordIdentity;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * A record and who holds it now; a record nobody holds has no holder key.
 *
 * @deprecated
 */
final class RecordHolder extends Data
{
    public function __construct(
        public readonly string $recordType,
        #[Ulid]
        public readonly string $recordId,
        public readonly AssignmentData|Optional $holder = new Optional(),
    ) {}

    /**
     * @param  Option<AssignmentHolder>  $holder
     */
    public static function of(RecordIdentity $record, Option $holder): self
    {
        $orElse = $holder->map(AssignmentData::ofHolder(...))->getOrElse(Optional::create());

        return new self(
            $record->type,
            $record->id,
            $orElse,
        );
    }
}
