<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use Domain\Sequences\Commands\ChangeSequence\ChangeSequenceCommand;
use Domain\Sequences\Http\Requests\SaveSequenceRequest;
use Domain\Sequences\Http\Requests\SequenceRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * @deprecated
 */
final readonly class ChangeSequenceController
{
    #[DispatchesCommand(ChangeSequenceCommand::class)]
    public function __invoke(
        SaveSequenceRequest $request,
        SequenceRequest $address,
        CommandBus $commands,
        Redirector $redirect,
    ): RedirectResponse {
        $id = $address->sequenceId();
        $edit = $request->toData();
        $commands->run(new ChangeSequenceCommand($id, $edit->version, $edit->name, $edit->steps));

        return $redirect->to(route('sequences.sequence', ['sequence' => $id], false), 303);
    }
}
