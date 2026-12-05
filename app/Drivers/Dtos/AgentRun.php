<?php

declare(strict_types=1);

namespace App\Drivers\Dtos;

use Spatie\LaravelData\Dto;

/**
 * One run of an agent's driver: the message it answers with the model and effort chosen, the account it runs on (by
 * the name of that account's folder of credentials), the agent whose home folder it keeps, and whether it continues
 * that agent's native session or starts it.
 */
final class AgentRun extends Dto
{
    public function __construct(
        public readonly string $model,
        public readonly string $effort,
        public readonly string $prompt,
        public readonly string $account,
        public readonly string $agent,
        public readonly bool $continues,
        public readonly string $session,
    ) {}
}
