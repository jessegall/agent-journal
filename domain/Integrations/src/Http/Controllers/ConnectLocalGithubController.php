<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Handover\OneTimeCode;
use App\Deprecated\Http\Responses\PageActionResponder;
use Domain\Integrations\Commands\IssueGithubHandover\IssueGithubHandoverCommand;
use Domain\Integrations\Http\Support\LocalGithubLogin;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class ConnectLocalGithubController
{
    #[DispatchesCommand(IssueGithubHandoverCommand::class)]
    public function __invoke(
        LocalGithubLogin $login,
        OneTimeCode $codes,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $login->assertAvailable();

        $code = $codes->make();
        $commands->run(new IssueGithubHandoverCommand($codes->digestOf($code)))->get();
        $login->requestConnection($code);

        return $responses->back();
    }
}
