<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Bus\Contracts\CommandBus;
use App\Console\Concerns\NamesStoredSkill;
use App\Console\Concerns\PrintsSkillRefusals;
use App\Skills\Commands\RestoreSkill\RestoreSkillCommand;
use App\Skills\SkillAuthoringService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Saves an earlier revision's content as a new revision of a stored skill.
 */
final class SkillRestoreCommand extends Command
{
    use NamesStoredSkill;
    use PrintsSkillRefusals;

    protected $signature = 'skill:restore {number : The skill number or key} {--revision= : The revision to restore} {--expected-revision= : The revision you read} {--request-id= : Send again under the id a failed attempt printed}';

    protected $description = 'Restore an earlier revision of a stored skill';

    public function handle(SkillAuthoringService $console, CommandBus $commands): int
    {
        $requestId = (string) ($this->option('request-id') ?? Str::ulid());
        $this->line("Request id: {$requestId}");

        return $this->printRefusals($console, fn (): mixed => $this->restoreSkill($console, $commands, $requestId));
    }

    private function restoreSkill(SkillAuthoringService $console, CommandBus $commands, string $requestId): mixed
    {
        $skill = $console->storedSkill($this->skillNumber());

        $revision = $commands->run(
            new RestoreSkillCommand(
                skill: $skill->id,
                revision: (int) $this->option('revision'),
                expectedRevision: (int) $this->option('expected-revision'),
                requestId: $requestId,
            ),
        )->get();

        return $console->savedLines($revision);
    }
}
