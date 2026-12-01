<?php

declare(strict_types=1);

namespace App\Drivers\Values;

/**
 * One run of an agent's driver: the message it answers with the model and effort chosen, the account it runs on (by
 * the name of that account's folder of credentials), the agent whose home folder it keeps, and whether it continues
 * that agent's conversation or starts it.
 */
final readonly class AgentRun
{
    public function __construct(
        public string $model,
        public string $effort,
        public string $prompt,
        public string $account,
        public string $agent,
        public bool $continues,
        public string $session,
    ) {}
}
