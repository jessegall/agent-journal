<?php

declare(strict_types=1);

namespace App\Agents\Dtos;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

final class AgentSessionDisplay extends Dto
{
    public function __construct(
        #[Ulid]
        public readonly string|null $sessionId,
        public readonly string|null $sessionDriverLabel,
        public readonly string|null $sessionModel,
        public readonly string|null $sessionEffort,
    ) {}
}
