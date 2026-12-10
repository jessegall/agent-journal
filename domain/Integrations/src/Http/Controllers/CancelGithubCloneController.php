<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Responses\PageActionResponder;
use Domain\Integrations\Commands\CancelGithubClone\CancelGithubCloneCommand;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class CancelGithubCloneController
{
    #[DispatchesCommand(CancelGithubCloneCommand::class)]
    public function __invoke(string $import, CommandBus $commands, PageActionResponder $responses): RedirectResponse
    {
        $commands->run(new CancelGithubCloneCommand($import));

        return $responses->back();
    }
}
