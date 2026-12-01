<?php

declare(strict_types=1);

namespace App\Http\Controllers\Skills;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Skills\Commands\DisableSkill\DisableSkillCommand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Turns a skill off for the whole journal, so no agent can load it while each profile keeps its choice, and returns to the page.
 */
final readonly class TurnSkillOffController
{
    #[Dispatches(DisableSkillCommand::class)]
    public function __invoke(string $skill, CommandBus $commands, Redirector $redirect): RedirectResponse
    {
        $commands->run(new DisableSkillCommand($skill));

        return $redirect->back(303);
    }
}
