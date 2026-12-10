<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Commands;

use App\Deprecated\Bus\ConsoleOwner;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Console\Concerns\AuthorsSkills;
use App\Deprecated\Console\Concerns\NamesStoredSkill;
use App\Deprecated\Console\Concerns\PrintsSkillRefusals;
use App\Deprecated\Skills\Commands\ReviseSkill\ReviseSkillCommand;
use App\Deprecated\Skills\Contracts\SkillCatalogue;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Saves an earlier revision's content as a new revision of a stored skill.
 *
 * @deprecated
 */
final class SkillRestoreCommand extends Command
{
    use AuthorsSkills;
    use NamesStoredSkill;
    use PrintsSkillRefusals;

    protected $signature = 'skill:restore {number : The skill number or key} {--revision= : The revision to restore} {--expected-revision= : The revision you read} {--request-id= : Send again under the id a failed attempt printed}';

    protected $description = 'Restore an earlier revision of a stored skill';

    public function handle(ConsoleOwner $owner, SkillCatalogue $skills, CommandBus $commands): int
    {
        $requestId = (string) ($this->option('request-id') ?? Str::ulid());
        $this->line("Request id: {$requestId}");

        return $this->printRefusals($owner, fn (): mixed => $this->restoreSkill($skills, $commands, $requestId));
    }

    private function restoreSkill(SkillCatalogue $skills, CommandBus $commands, string $requestId): mixed
    {
        $skill = $this->storedSkill($this->skillNumber(), $skills);

        $revision = $commands->run(
            new ReviseSkillCommand(
                $requestId,
                $skill->id,
                (int) $this->option('expected-revision'),
                null,
                (int) $this->option('revision'),
            ),
        )->get();

        return $this->savedLines($revision);
    }
}
