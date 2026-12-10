<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Skills;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Skills\Commands\SwitchSkill\SwitchSkillCommand;
use App\Deprecated\Skills\Enums\SkillSwitch;
use Illuminate\Http\RedirectResponse;

/**
 * Turns a skill on for the whole journal, so the profiles given it can load it again, and returns to the page.
 *
 * @deprecated
 */
final readonly class TurnSkillOnController
{
    #[DispatchesCommand(SwitchSkillCommand::class)]
    public function __invoke(string $skill, CommandBus $commands, PageActionResponder $responses): RedirectResponse
    {
        $commands->run(new SwitchSkillCommand(skill: $skill, switch: SkillSwitch::On));

        return $responses->back();
    }
}
