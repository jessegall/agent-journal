<?php

declare(strict_types=1);

namespace App\Agents\Commands\SubmitSubagentReport;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Attributes\Commands\RepeatableRead;
use App\Attributes\Commands\RetainedActorRequestKey;
use App\Policies\MessagePolicy;
use App\Support\Command;
use Spatie\LaravelData\Attributes\Validation\Required;

/**
 * The child reports on its job from the session bound to it: the report replies to the brief and ends the job. The
 * answer is the report's message id.
 *
 * @extends Command<string>
 */
#[RepeatableRead]
#[RetainedActorRequestKey]
#[Authorize(MessagePolicy::class, AccessType::Create)]
final readonly class SubmitSubagentReportCommand extends Command
{
    public function __construct(public string $jobId, #[Required]
        public string $body) {}
}
