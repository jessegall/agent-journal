<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Setups;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Requests\Setups\ChooseSetupRepositoryRequest;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Setups\Commands\ChooseSetupRepository\ChooseSetupRepositoryCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Clones the repository the owner picked on the setup's repository step and opens the step after it.
 *
 * @deprecated
 */
final readonly class ChooseSetupRepositoryController
{
    #[DispatchesCommand(ChooseSetupRepositoryCommand::class)]
    public function __invoke(
        string $run,
        ChooseSetupRepositoryRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $repositoryId = $request->repositoryId();
        $fullName = $request->fullName();

        $commands->run(new ChooseSetupRepositoryCommand(
            $run,
            revision: $request->revision(),
            repositoryId: $repositoryId,
            fullName: $fullName,
        ));

        return $responses->to(route('setups.show', ['run' => $run]));
    }
}
