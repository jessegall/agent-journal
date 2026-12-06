<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponses;
use Domain\Integrations\Commands\CancelGithubClone\CancelGithubCloneCommand;
use Illuminate\Http\RedirectResponse;

final readonly class CancelGithubCloneController
{
    #[DispatchesCommand(CancelGithubCloneCommand::class)]
    public function __invoke(string $import, CommandBus $commands, PageActionResponses $responses): RedirectResponse
    {
        $commands->run(new CancelGithubCloneCommand($import));

        return $responses->back();
    }
}
