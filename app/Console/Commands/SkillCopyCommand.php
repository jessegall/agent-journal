<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Bus\Contracts\CommandBus;
use App\Console\Concerns\PrintsSkillRefusals;
use App\Skills\Commands\CreateSkill\CreateSkillCommand;
use App\Skills\SkillAuthoringService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Copies a skill you may read, shipped or stored, into a new stored skill under a user- key.
 */
final class SkillCopyCommand extends Command
{
    use PrintsSkillRefusals;

    protected $signature = 'skill:copy {key : The skill to copy} {new-key : A new user- key}
        {--request-id= : Send again under the id a failed attempt printed}';

    protected $description = 'Copy a skill into a new stored skill';

    public function handle(SkillAuthoringService $console, CommandBus $commands): int
    {
        $requestId = (string) ($this->option('request-id') ?? Str::ulid());
        $this->line("Request id: {$requestId}");

        return $this->printRefusals($console, fn (): mixed => $this->copySkill($console, $commands, $requestId));
    }

    private function copySkill(SkillAuthoringService $console, CommandBus $commands, string $requestId): mixed
    {
        $revision = $commands->run(
            new CreateSkillCommand(
                $requestId,
                (string) $this->argument('new-key'),
                null,
                (string) $this->argument('key'),
            ),
        )->get();

        return $console->savedLines($revision);
    }
}
