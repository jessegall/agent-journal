<?php

declare(strict_types=1);

namespace Domain\Problems\Commands\RequestProblemHelp;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Attributes\RetainedActorRequestKey;
use Domain\Problems\Data\ProblemHelpAddress;
use Domain\Problems\Dtos\ProblemHelpRecipient;
use Domain\Problems\Dtos\ProblemVersion;
use Domain\Problems\Policies\ProblemPolicy;
use Domain\Problems\ProblemCommand;

/**
 * The owner hands the problem they saw to an agent, an existing one or a new one, with an optional note; answers the
 * route of the pair conversation the message went to, the same route for a retry of the same request. The target
 * inbox's memberships and the readers of the handoff message are read without row locks.
 *
 * @extends ProblemCommand<ProblemHelpAddress>
 */
#[ReadsOneSnapshot]
#[RetainedActorRequestKey]
#[HandledBy(RequestProblemHelpHandler::class)]
#[Authorize(ProblemPolicy::class, AccessType::Edit)]
final readonly class RequestProblemHelpCommand extends ProblemCommand
{
    public function __construct(
        public ProblemVersion $problem,
        public ProblemHelpRecipient $recipient,
        public string $note,
    ) {}
}
