<?php

declare(strict_types=1);

namespace App\Profiles\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

final class ShowProfileRunPayload extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
    ) {}
}
