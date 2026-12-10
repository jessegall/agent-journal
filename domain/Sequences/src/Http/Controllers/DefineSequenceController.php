<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use Domain\Sequences\Commands\DefineSequence\DefineSequenceCommand;
use Domain\Sequences\Http\Requests\SaveSequenceRequest;
use Domain\Sequences\Http\Resolvers\SequenceOwnerResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * @deprecated
 */
final readonly class DefineSequenceController
{
    #[DispatchesCommand(DefineSequenceCommand::class)]
    public function __invoke(
        SaveSequenceRequest $request,
        CommandBus $commands,
        SequenceOwnerResolver $owner,
        Redirector $redirect,
    ): RedirectResponse {
        $edit = $request->toData();
        $sequence = $commands->run(new DefineSequenceCommand($edit->name, $edit->steps, $owner->resolve()->key()))->get();

        return $redirect->to(route('sequences.sequence', ['sequence' => $sequence->id], false), 303);
    }
}
