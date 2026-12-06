<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use Domain\Sequences\Commands\StartSequenceRun\StartSequenceRunCommand;
use Domain\Sequences\Http\Requests\StartSequenceRunRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

final readonly class StartSequenceRunController
{
    #[DispatchesCommand(StartSequenceRunCommand::class)]
    public function __invoke(
        string $sequence,
        StartSequenceRunRequest $request,
        CommandBus $commands,
        Redirector $redirect,
    ): RedirectResponse {
        $run = $commands->run(new StartSequenceRunCommand($sequence, $request->sessionId()))->get();

        return $redirect->route('sequences.run', ['run' => $run], 303);
    }
}
