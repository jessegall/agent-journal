<?php

declare(strict_types=1);

namespace App\Problems\Commands\LinkProblemHandoffMessage;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Problems\Policies\ProblemPolicy;
use App\Support\Command;

/**
 * Links a handed-off problem to the message its handoff sent, so the recipient's read of it shows.
 *
 * @extends Command<null>
 */
#[Authorize(ProblemPolicy::class, AccessType::Edit)]
final readonly class LinkProblemHandoffMessageCommand extends Command
{
    public function __construct(
        public string $problemId,
        public string $messageId,
    ) {}
}
