<?php

declare(strict_types=1);

namespace App\Http\Controllers\Skills;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Skills\Commands\EnableSkill\EnableSkillCommand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Turns a skill on for the whole journal, so the profiles given it can load it again, and returns to the page.
 */
final readonly class TurnSkillOnController
{
    #[Dispatches(EnableSkillCommand::class)]
    public function __invoke(string $skill, CommandBus $commands, Redirector $redirect): RedirectResponse
    {
        $commands->run(new EnableSkillCommand($skill));

        return $redirect->back(303);
    }
}
