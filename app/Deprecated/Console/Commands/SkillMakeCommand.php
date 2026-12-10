<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Commands;

use App\Deprecated\Bus\ConsoleOwner;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Console\Concerns\AuthorsSkills;
use App\Deprecated\Console\Concerns\ParsesAudienceOptions;
use App\Deprecated\Console\Concerns\PrintsSkillRefusals;
use App\Deprecated\Skills\Commands\CreateSkill\CreateSkillCommand;
use App\Deprecated\Skills\Dtos\SkillDraft;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Stores a new skill under a user- key from a Markdown body, as the journal's owner. The request id is printed first,
 * so a retry can send it again.
 *
 * @deprecated
 */
final class SkillMakeCommand extends Command
{
    use AuthorsSkills;
    use ParsesAudienceOptions;
    use PrintsSkillRefusals;

    protected $signature = 'skill:make {key : A new user- key} {--name= : The display name, the key unless given} {--description= : What the skill is for} {--body=- : The Markdown body, - to read it from standard input} {--conditions= : The condition as JSON} {--profile=* : Profile keys} {--driver=* : Driver keys} {--provider=* : Provider keys} {--request-id= : Send again under the id a failed attempt printed}';

    protected $description = 'Store a new skill';

    public function handle(ConsoleOwner $owner, CommandBus $commands): int
    {
        $requestId = (string) ($this->option('request-id') ?? Str::ulid());
        $this->line("Request id: {$requestId}");

        return $this->printRefusals($owner, fn (): mixed => $this->makeSkill($commands, $requestId));
    }

    private function makeSkill(CommandBus $commands, string $requestId): mixed
    {
        $key = (string) $this->argument('key');

        $name = (string) ($this->option('name') ?? $key);
        $description = (string) $this->option('description');
        $sections = $this->sectionsOf($this->bodyOption() ?? '-');
        $condition = $this->conditionOf($this->conditionsOption(), $this->audience());
        $draft = new SkillDraft($name, $description, $sections, $condition);

        return $this->savedLines(
            $commands->run(new CreateSkillCommand($requestId, $key, $draft))->get(),
        );
    }
}
