<?php

declare(strict_types=1);

namespace App\Projects\Dtos;

use SensitiveParameter;

final readonly class CloneAccess
{
    public function __construct(
        public string $relayPath,
        #[SensitiveParameter]
        public string $header,
        public string $origin,
    ) {}
}
