<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Bus\Contracts\CommandBus;
use App\Console\Concerns\PrintsSkillRefusals;
use App\Skills\Commands\SwitchSkill\SwitchSkillCommand;
use App\Skills\Enums\SkillSwitch;
use App\Skills\SkillAuthoringService;
use Illuminate\Console\Command;

/**
 * Switches a skill off for the whole journal: it still shows, but no agent is given it.
 */
final class SkillDisableCommand extends Command
{
    use PrintsSkillRefusals;

    protected $signature = 'skill:disable {skill : The skill key}';

    protected $description = 'Switch a skill off for every agent';

    public function handle(SkillAuthoringService $console, CommandBus $commands): int
    {
        return $this->printRefusals($console, fn (): mixed => $this->disableSkill($commands));
    }

    private function disableSkill(CommandBus $commands): mixed
    {
        $skill = (string) $this->argument('skill');
        $commands->run(new SwitchSkillCommand(skill: $skill, switch: SkillSwitch::Off));

        return ["Skill {$skill} is off: no agent is given it."];
    }
}
