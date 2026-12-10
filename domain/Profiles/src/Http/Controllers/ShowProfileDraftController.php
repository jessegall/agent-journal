<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use Domain\Profiles\Commands\ReadScriptDraft\ReadScriptDraftCommand;
use Domain\Profiles\Data\ProfileDraftData;
use Domain\Profiles\Dtos\ShowProfileDraftPayload;

/**
 * Answers a profile's shared draft with what checking it finds now.
 *
 * @deprecated
 */
final readonly class ShowProfileDraftController
{
    #[DispatchesCommand(ReadScriptDraftCommand::class)]
    public function __invoke(ShowProfileDraftPayload $call, CommandBus $commands): ProfileDraftData
    {
        $read = $commands->run(new ReadScriptDraftCommand($call->profile));

        return $read->get();
    }
}
