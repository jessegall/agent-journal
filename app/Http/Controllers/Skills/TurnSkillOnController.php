<?php

declare(strict_types=1);

namespace App\Http\Controllers\Skills;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use App\Skills\Commands\EnableSkill\EnableSkillCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Turns a skill on for the whole journal, so the profiles given it can load it again, and returns to the page.
 */
final readonly class TurnSkillOnController
{
    #[DispatchesCommand(EnableSkillCommand::class)]
    public function __invoke(string $skill, CommandBus $commands, PageActionResponder $responses): RedirectResponse
    {
        $commands->run(new EnableSkillCommand($skill));

        return $responses->back();
    }
}
