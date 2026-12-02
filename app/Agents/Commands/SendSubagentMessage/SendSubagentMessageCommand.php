<?php

declare(strict_types=1);

namespace App\Agents\Commands\SendSubagentMessage;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Attributes\Commands\RetainedActorRequestKey;
use App\Policies\AgentPolicy;
use App\Support\Command;
use Spatie\LaravelData\Attributes\Validation\Required;

/**
 * A parent writes to the child of a job it delegated, while the job is open, what it forgot or what it means: the message
 * replies to the brief in the pair's inbox and reaches the child's running session as its turn work. It answers the
 * message's id, the same again for the same request key.
 *
 * @extends Command<string>
 */
#[RetainedActorRequestKey]
#[Authorize(AgentPolicy::class, AccessType::Create)]
final readonly class SendSubagentMessageCommand extends Command
{
    public function __construct(#[Required]
        public string $jobId, #[Required]
        public string $body) {}
}
