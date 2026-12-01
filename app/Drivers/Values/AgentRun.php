<?php

declare(strict_types=1);

namespace App\Drivers\Values;

use SensitiveParameter;

/**
 * One run of an agent's program: the model and effort chosen for it, the message it starts on and the credential of
 * the account it runs on.
 */
final readonly class AgentRun
{
    public function __construct(
        public string $model,
        public string $effort,
        public string $prompt,
        #[SensitiveParameter]
        public string $credential,
    ) {}
}
