<?php

declare(strict_types=1);

namespace Domain\Profiles\Console\Commands;

use App\Bus\Contracts\CommandBus;
use App\Console\Concerns\PrintsSkillRefusals;
use App\Sessions\Support\StartProfileKey;
use App\Skills\Enums\SkillAccess;
use App\Skills\SkillAuthoringService;
use Domain\Profiles\Commands\SetProfileSkillAccess\SetProfileSkillAccessCommand;
use Illuminate\Console\Command;

/**
 * Sets what a profile's agents get of a skill: none, access, or mandatory at the start of a session.
 */
final class SkillAccessCommand extends Command
{
    use PrintsSkillRefusals;

    protected $signature = 'skill:access {skill : The skill key} {profile : The profile key} {access : none, access or mandatory}';

    protected $description = 'Set the access a profile has to a skill';

    public function handle(SkillAuthoringService $console, CommandBus $commands): int
    {
        return $this->printRefusals($console, fn (): mixed => $this->setAccess($commands));
    }

    private function setAccess(CommandBus $commands): mixed
    {
        $skill = (string) $this->argument('skill');
        $profile = StartProfileKey::fromString((string) $this->argument('profile'));
        $access = SkillAccess::from((string) $this->argument('access'));
        $commands->run(new SetProfileSkillAccessCommand($profile, skill: $skill, access: $access));

        return ["Profile {$profile} has {$access->value} to skill {$skill}."];
    }
}
