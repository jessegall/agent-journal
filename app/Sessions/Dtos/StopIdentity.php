<?php

declare(strict_types=1);

namespace App\Sessions\Dtos;

use App\Data\Attributes\Rules\ExternalId;
use App\Support\Inputs\Data\HookIdentity;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * One stop of an agent's session, by the id of its stop hook call: what a stop check is kept under.
 */
final class StopIdentity extends Dto
{
    public function __construct(
        #[Ulid]
        public readonly string $agentId,
        #[Ulid]
        public readonly string $sessionId,
        #[ExternalId('the driver')]
        public readonly string $stopId,
    ) {}

    public static function ofHook(HookIdentity $hook): self
    {
        return new self($hook->agentId, $hook->sessionId, $hook->hookId);
    }
}
