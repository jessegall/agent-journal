<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\AwaitProcess;

use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Enums\AwaitOutcome;

/**
 * Records that the acting agent waits for a process it started, so it may stop until the process ends, or says that it
 * ended already.
 *
 * @extends Command<AwaitOutcome>
 */
final readonly class AwaitProcessCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $processId  a background process the agent started
     * @param  Option<string>  $inboxId  the inbox the agent works in and goes on in after the process; none outside one
     */
    public function __construct(
        public string $processId,
        public Option $inboxId = new None(),
    ) {}
}
