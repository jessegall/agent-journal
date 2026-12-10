<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Commands;

use App\Deprecated\Bus\ConsoleOwner;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Console\Concerns\PrintsSkillRefusals;
use App\Deprecated\Skills\Commands\SwitchSkill\SwitchSkillCommand;
use App\Deprecated\Skills\Enums\SkillSwitch;
use Illuminate\Console\Command;

/**
 * Switches a skill off for the whole journal: it still shows, but no agent is given it.
 *
 * @deprecated
 */
final class SkillDisableCommand extends Command
{
    use PrintsSkillRefusals;

    protected $signature = 'skill:disable {skill : The skill key}';

    protected $description = 'Switch a skill off for every agent';

    public function handle(ConsoleOwner $owner, CommandBus $commands): int
    {
        return $this->printRefusals($owner, fn (): mixed => $this->disableSkill($commands));
    }

    private function disableSkill(CommandBus $commands): mixed
    {
        $skill = (string) $this->argument('skill');
        $commands->run(new SwitchSkillCommand(skill: $skill, switch: SkillSwitch::Off));

        return ["Skill {$skill} is off: no agent is given it."];
    }
}
