<?php

declare(strict_types=1);

namespace App\Agents\Commands\StartAgent;

use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Support\Command;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Required;

/**
 * The owner starts a new agent on a driver and one of its accounts, with the model and effort chosen; its first run
 * answers the first message it is sent. The answer is the new agent's id.
 *
 * @extends Command<string>
 */
#[Authorize(AgentPolicy::class, AccessType::Create)]
final readonly class StartAgentCommand extends Command
{
    /**
     * The most characters an agent's name holds.
     */
    public const int NAME_CHARACTER_LIMIT = 255;

    public function __construct(
        #[Required, Max(self::NAME_CHARACTER_LIMIT)]
        public string $name,
        #[Required]
        public string $driver,
        #[Required]
        public string $accountId,
        #[Required]
        public string $model,
        #[Required]
        public string $effort,
        #[Required]
        public string $profileKey,
    ) {}
}
