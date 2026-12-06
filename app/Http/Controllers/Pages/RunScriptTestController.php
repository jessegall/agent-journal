<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pages;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Scripts\RunScriptTestRequest;
use App\Http\Responses\PageActionResponses;
use App\Profiles\ProfileKey;
use App\Scripts\Commands\RunScriptTest\RunScriptTestCommand;
use Illuminate\Http\RedirectResponse;

final readonly class RunScriptTestController
{
    #[DispatchesCommand(RunScriptTestCommand::class)]
    public function __invoke(
        string $profile,
        RunScriptTestRequest $request,
        CommandBus $commands,
        PageActionResponses $responses,
    ): RedirectResponse {
        $input = $request->toData();
        $key = ProfileKey::fromString($profile);
        $command = new RunScriptTestCommand($key, $input->workingVersion, $input->scenario);
        $run = $commands->run($command)->get();

        return $responses->backWith('scriptTestRun', $run->id);
    }
}
