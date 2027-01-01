<?php

declare(strict_types=1);

namespace Domain\Demos\Commands\IssueDemoTicket;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Demos\Models\Demo;
use SensitiveParameter;

/**
 * A signed-in person asks for the one-time code that opens the running demo from their session.
 *
 * @extends Command<string>
 */
#[Policy(Demo::class, Authorize::Read)]
final readonly class IssueDemoTicketCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Demo::class)]
        public string $demoId,
        #[SensitiveParameter]
        public string $sessionId,
        public string $journalOrigin,
    ) {}
}
