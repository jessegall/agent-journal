<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Commands;

use App\Deprecated\Bus\ConsoleOwner;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Console\Concerns\AuthorsSkills;
use App\Deprecated\Console\Concerns\PrintsSkillRefusals;
use App\Deprecated\Skills\Commands\CreateSkill\CreateSkillCommand;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Copies a skill you may read, shipped or stored, into a new stored skill under a user- key.
 *
 * @deprecated
 */
final class SkillCopyCommand extends Command
{
    use AuthorsSkills;
    use PrintsSkillRefusals;

    protected $signature = 'skill:copy {key : The skill to copy} {new-key : A new user- key}
        {--request-id= : Send again under the id a failed attempt printed}';

    protected $description = 'Copy a skill into a new stored skill';

    public function handle(ConsoleOwner $owner, CommandBus $commands): int
    {
        $requestId = (string) ($this->option('request-id') ?? Str::ulid());
        $this->line("Request id: {$requestId}");

        return $this->printRefusals($owner, fn (): mixed => $this->copySkill($commands, $requestId));
    }

    private function copySkill(CommandBus $commands, string $requestId): mixed
    {
        $revision = $commands->run(
            new CreateSkillCommand(
                $requestId,
                (string) $this->argument('new-key'),
                null,
                (string) $this->argument('key'),
            ),
        )->get();

        return $this->savedLines($revision);
    }
}
