<?php

declare(strict_types=1);

namespace App\Support\Inputs\Data;

use Spatie\LaravelData\Dto;

final class HookIdentity extends Dto
{
    public function __construct(
        public readonly string $agentId,
        public readonly string $sessionId,
        public readonly string $hookId,
        public readonly string $inputDigest,
    ) {}
}
