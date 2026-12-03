<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Controllers;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Projects\Contracts\ProjectDestination;
use Domain\Sequences\Commands\DefineSequence\DefineSequenceCommand;
use Domain\Sequences\Http\Requests\SaveSequenceRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

final readonly class DefineSequenceController
{
    #[Dispatches(DefineSequenceCommand::class)]
    public function __invoke(
        SaveSequenceRequest $request,
        CommandBus $commands,
        ProjectDestination $destination,
        Redirector $redirect,
    ): RedirectResponse {
        $owner = $destination->ownerFor($request->chosenProject());
        $edit = $request->toData();
        $id = $commands->run(new DefineSequenceCommand($edit->name, $edit->steps, $owner->key()));

        return $redirect->to(route('sequences.sequence', ['sequence' => $id], false), 303);
    }
}
