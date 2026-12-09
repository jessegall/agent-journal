<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Bus\ConsoleOwner;
use App\Bus\Contracts\CommandBus;
use App\Console\Concerns\AuthorsSkills;
use App\Console\Concerns\ParsesAudienceOptions;
use App\Console\Concerns\PrintsSkillRefusals;
use App\Skills\Commands\CreateSkill\CreateSkillCommand;
use App\Skills\Dtos\SkillDraft;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Stores a new skill under a user- key from a Markdown body, as the journal's owner. The request id is printed first,
 * so a retry can send it again.
 */
final class SkillMakeCommand extends Command
{
    use AuthorsSkills;
    use ParsesAudienceOptions;
    use PrintsSkillRefusals;

    protected $signature = 'skill:make {key : A new user- key} {--name= : The display name, the key unless given} {--description= : What the skill is for} {--body=- : The Markdown body, - to read it from standard input} {--conditions= : The condition as JSON} {--profile=* : Profile keys} {--base=* : Built-in profiles the profile starts from} {--driver=* : Driver keys} {--provider=* : Provider keys} {--ability=* : An ability the profile must grant, as policy class:ability} {--request-id= : Send again under the id a failed attempt printed}';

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
