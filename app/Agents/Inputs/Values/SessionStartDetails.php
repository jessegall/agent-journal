<?php

declare(strict_types=1);

namespace App\Agents\Inputs\Values;

use App\Drivers\Hooks\Enums\ContextStartType;

final readonly class SessionStartDetails
{
    public function __construct(
        public string $vendorSessionId,
        public ContextStartType $source,
        public string|null $transcriptPath,
    ) {}
}
