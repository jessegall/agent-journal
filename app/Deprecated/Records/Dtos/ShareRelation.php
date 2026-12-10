<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Dtos;

use App\Deprecated\Records\Enums\ShareRelationType;
use Spatie\LaravelData\Dto;

/**
 * One relation a shareable record type declares: its stable name, owned or linked, and the capability a record must
 * advertise to be reached through it.
 *
 * @deprecated
 */
final class ShareRelation extends Dto
{
    public function __construct(
        public readonly string $name,
        public readonly ShareRelationType $type,
        public readonly string $capability,
    ) {}
}
