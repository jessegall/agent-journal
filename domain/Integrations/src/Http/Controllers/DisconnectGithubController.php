<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Responses\PageActionResponder;
use Domain\Integrations\Commands\DisconnectGithubAccount\DisconnectGithubAccountCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Disconnects the owner's GitHub account from the Integrations page.
 *
 * @deprecated
 */
final readonly class DisconnectGithubController
{
    #[DispatchesCommand(DisconnectGithubAccountCommand::class)]
    public function __invoke(CommandBus $commands, PageActionResponder $responses): RedirectResponse
    {
        $commands->run(new DisconnectGithubAccountCommand());

        return $responses->backWithNotice('GitHub disconnected');
    }
}
