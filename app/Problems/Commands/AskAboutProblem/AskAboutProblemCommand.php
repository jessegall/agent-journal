<?php

declare(strict_types=1);

namespace App\Problems\Commands\AskAboutProblem;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RepeatableRead;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Bus\Command;
use App\Problems\Dtos\ProblemHelpRecipient;
use App\Problems\Dtos\ProblemVersion;
use App\Problems\Policies\ProblemPolicy;

/**
 * The owner hands the problem they saw to an agent, an existing one or a new one, with an optional note; answers the
 * route of the pair conversation the message went to, the same route for a retry of the same request.
 *
 * @extends Command<string>
 */
#[RepeatableRead]
#[RetainedActorRequestKey]
#[Authorize(ProblemPolicy::class, AccessType::Edit)]
final readonly class AskAboutProblemCommand extends Command
{
    public function __construct(
        public ProblemVersion $problem,
        public ProblemHelpRecipient $recipient,
        public string $note,
    ) {}
}
