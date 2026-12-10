<?php

declare(strict_types=1);

namespace App\Http\Controllers\Skills;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use App\Skills\Commands\SwitchSkill\SwitchSkillCommand;
use App\Skills\Enums\SkillSwitch;
use Illuminate\Http\RedirectResponse;

/**
 * Turns a skill off for the whole journal, so no agent can load it while each profile keeps its choice, and returns
 * to the page.
 *
 * @deprecated
 */
final readonly class TurnSkillOffController
{
    #[DispatchesCommand(SwitchSkillCommand::class)]
    public function __invoke(string $skill, CommandBus $commands, PageActionResponder $responses): RedirectResponse
    {
        $commands->run(new SwitchSkillCommand(skill: $skill, switch: SkillSwitch::Off));

        return $responses->back();
    }
}
