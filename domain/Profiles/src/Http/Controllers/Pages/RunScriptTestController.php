<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Controllers\Pages;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\RunScriptTest\RunScriptTestCommand;
use Domain\Profiles\Http\Requests\Scripts\RunScriptTestRequest;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class RunScriptTestController
{
    #[DispatchesCommand(RunScriptTestCommand::class)]
    public function __invoke(
        string $profile,
        RunScriptTestRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $input = $request->toData();
        $key = StartProfileKey::fromString($profile);
        $command = new RunScriptTestCommand($key, workingVersion: $input->workingVersion, scenario: $input->scenario);
        $run = $commands->run($command)->get();

        return $responses->backWith('scriptTestRun', $run->id);
    }
}
