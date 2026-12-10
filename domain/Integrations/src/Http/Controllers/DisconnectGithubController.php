<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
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
