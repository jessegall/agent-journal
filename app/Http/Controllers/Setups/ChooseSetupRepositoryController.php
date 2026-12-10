<?php

declare(strict_types=1);

namespace App\Http\Controllers\Setups;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Setups\ChooseSetupRepositoryRequest;
use App\Http\Responses\PageActionResponder;
use App\Setups\Commands\ChooseSetupRepository\ChooseSetupRepositoryCommand;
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
