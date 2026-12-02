<?php

declare(strict_types=1);

namespace App\Agents\Commands\StartSubagent;

use App\Agents\Data\StartedSubagentData;
use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Attributes\Commands\RepeatableRead;
use App\Attributes\Commands\RetainedActorRequestKey;
use App\Policies\AgentPolicy;
use App\Support\Command;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Required;

/**
 * A root agent delegates a job to a fresh child of a profile its own profile may delegate to, under its owner's open
 * assignment: the child, the pair's inbox, the brief and the job are kept at once, and the child's session starts
 * after.
 *
 * @extends Command<StartedSubagentData>
 */
#[RepeatableRead]
#[RetainedActorRequestKey]
#[Authorize(AgentPolicy::class, AccessType::Create)]
final readonly class StartSubagentCommand extends Command
{
    /**
     * The most characters a child's name holds.
     */
    public const int NAME_CHARACTER_LIMIT = 255;

    public function __construct(
        #[Required]
        public string $profileKey,
        #[Required, Max(self::NAME_CHARACTER_LIMIT)]
        public string $name,
        #[Required]
        public string $brief,
        public string|null $model = null,
        public string|null $effort = null,
        public string|null $reuseChildId = null,
    ) {}
}
