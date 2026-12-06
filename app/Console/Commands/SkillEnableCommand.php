<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Bus\Contracts\CommandBus;
use App\Console\Concerns\PrintsSkillRefusals;
use App\Skills\Commands\EnableSkill\EnableSkillCommand;
use App\Skills\SkillAuthoringService;
use Illuminate\Console\Command;

/**
 * Switches a switched-off skill on again.
 */
final class SkillEnableCommand extends Command
{
    use PrintsSkillRefusals;

    protected $signature = 'skill:enable {skill : The skill key}';

    protected $description = 'Switch a skill on again';

    public function handle(SkillAuthoringService $console, CommandBus $commands): int
    {
        return $this->printRefusals($console, fn (): mixed => $this->enableSkill($commands));
    }

    private function enableSkill(CommandBus $commands): mixed
    {
        $skill = (string) $this->argument('skill');
        $commands->run(new EnableSkillCommand($skill));

        return ["Skill {$skill} is on."];
    }
}
