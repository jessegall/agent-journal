<?php

declare(strict_types=1);

namespace App\Drivers\Values;

/**
 * One run of an agent's program: the model and effort chosen for it, the message it starts on and the account it runs
 * on, by the name of that account's folder of credentials.
 */
final readonly class AgentRun
{
    public function __construct(
        public string $model,
        public string $effort,
        public string $prompt,
        public string $account,
    ) {}
}
