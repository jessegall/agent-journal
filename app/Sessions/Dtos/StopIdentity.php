<?php

declare(strict_types=1);

namespace App\Sessions\Dtos;

use App\Support\Inputs\Dtos\HookIdentity;
use Spatie\LaravelData\Dto;

/**
 * One stop of an agent's session, by the id of its stop hook call: what a stop check is kept under.
 */
final class StopIdentity extends Dto
{
    public function __construct(
        public readonly string $agentId,
        public readonly string $sessionId,
        public readonly string $stopId,
    ) {}

    public static function ofHook(HookIdentity $hook): self
    {
        return new self($hook->agentId, $hook->sessionId, $hook->hookId);
    }
}
