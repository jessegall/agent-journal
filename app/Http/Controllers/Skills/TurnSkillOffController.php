<?php

declare(strict_types=1);

namespace App\Http\Controllers\Skills;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponses;
use App\Skills\Commands\DisableSkill\DisableSkillCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Turns a skill off for the whole journal, so no agent can load it while each profile keeps its choice, and returns to the page.
 */
final readonly class TurnSkillOffController
{
    #[DispatchesCommand(DisableSkillCommand::class)]
    public function __invoke(string $skill, CommandBus $commands, PageActionResponses $responses): RedirectResponse
    {
        $commands->run(new DisableSkillCommand($skill));

        return $responses->back();
    }
}
