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
 * Switches a switched-off skill on again.
 *
 * @deprecated
 */
final class SkillEnableCommand extends Command
{
    use PrintsSkillRefusals;

    protected $signature = 'skill:enable {skill : The skill key}';

    protected $description = 'Switch a skill on again';

    public function handle(ConsoleOwner $owner, CommandBus $commands): int
    {
        return $this->printRefusals($owner, fn (): mixed => $this->enableSkill($commands));
    }

    private function enableSkill(CommandBus $commands): mixed
    {
        $skill = (string) $this->argument('skill');
        $commands->run(new SwitchSkillCommand(skill: $skill, switch: SkillSwitch::On));

        return ["Skill {$skill} is on."];
    }
}
