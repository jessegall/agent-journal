<?php

declare(strict_types=1);

namespace App\Problems\Commands\AskAboutProblem;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Attributes\Commands\RetainedActorRequestKey;
use App\Policies\ProblemPolicy;
use App\Problems\Values\ProblemHelpRecipient;
use App\Problems\Values\ProblemHelpStart;
use App\Problems\Values\ProblemVersion;
use App\Support\Command;

/**
 * The owner hands the problem they saw to an agent, an existing one or a new one, with an optional note; answers the
 * route of the pair chat the message went to, the same route for a retry of the same request.
 *
 * @extends Command<string>
 */
#[RetainedActorRequestKey]
#[Authorize(ProblemPolicy::class, AccessType::Edit)]
final readonly class AskAboutProblemCommand extends Command
{
    public function __construct(
        public ProblemVersion $problem,
        public ProblemHelpRecipient|ProblemHelpStart $recipient,
        public string $note,
    ) {}
}
