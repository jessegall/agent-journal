<?php

declare(strict_types=1);

namespace App\Records\Dtos\Support;

use Carbon\CarbonImmutable;

/**
 * The record a caller asks for by its id, as it stands at a moment.
 */
final readonly class IdMomentSelection
{
    public function __construct(
        public string $id,
        public CarbonImmutable $moment,
    ) {}
}
