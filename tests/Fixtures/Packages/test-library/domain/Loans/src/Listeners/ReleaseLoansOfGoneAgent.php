<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Listeners;

use Acme\TestLibrary\Loans\Commands\ReleaseLoansOf\ReleaseLoansOfCommand;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Core\Agents\Events\AgentDismissed;

/**
 * Gives back the loans a dismissed agent did not work on yet.
 */
final readonly class ReleaseLoansOfGoneAgent
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Releases the untouched loans of the dismissed agent.
     */
    public function handle(AgentDismissed $gone): void
    {
        $this->commands->dispatch(new ReleaseLoansOfCommand($gone->actorId, isUntouchedOnly: true));
    }
}
