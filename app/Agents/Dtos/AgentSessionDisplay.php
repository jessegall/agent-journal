<?php

declare(strict_types=1);

namespace App\Agents\Dtos;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class AgentSessionDisplay extends Dto
{
    public function __construct(
        #[Ulid]
        public readonly string|null $sessionId = null,
        public readonly string|null $sessionDriverLabel = null,
        public readonly string|null $sessionModel = null,
        public readonly string|null $sessionEffort = null,
    ) {}
}
