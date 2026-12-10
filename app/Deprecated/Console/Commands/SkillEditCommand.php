<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Commands;

use App\Deprecated\Bus\ConsoleOwner;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Console\Concerns\AuthorsSkills;
use App\Deprecated\Console\Concerns\NamesStoredSkill;
use App\Deprecated\Console\Concerns\ParsesAudienceOptions;
use App\Deprecated\Console\Concerns\PrintsSkillRefusals;
use App\Deprecated\Skills\Commands\ReviseSkill\ReviseSkillCommand;
use App\Deprecated\Skills\Contracts\SkillCatalogue;
use App\Deprecated\Skills\Dtos\SectionDraft;
use App\Deprecated\Skills\Dtos\SkillDraft;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Saves a new revision of a stored skill against the revision you read; what you leave out stays as it was.
 *
 * @deprecated
 */
final class SkillEditCommand extends Command
{
    use AuthorsSkills;
    use NamesStoredSkill;
    use ParsesAudienceOptions;
    use PrintsSkillRefusals;

    protected $signature = 'skill:edit {number : The skill number or key} {--expected-revision= : The revision you read} {--name=} {--description=} {--body= : The Markdown body, - to read it from standard input} {--conditions= : The condition as JSON} {--profile=*} {--driver=*} {--provider=*} {--request-id= : Send again under the id a failed attempt printed}';

    protected $description = 'Save a new revision of a stored skill';

    public function handle(ConsoleOwner $owner, SkillCatalogue $skills, CommandBus $commands): int
    {
        $requestId = (string) ($this->option('request-id') ?? Str::ulid());
        $this->line("Request id: {$requestId}");

        return $this->printRefusals($owner, fn (): mixed => $this->editSkill($skills, $commands, $requestId));
    }

    /**
     * @return list<SectionDraft>
     */
    private function draftSections(string|null $body, SkillDraft $current): array
    {
        if ($body === null) {
            return $current->sections;
        }

        return $this->sectionsOf($body);
    }

    private function draftCondition(SkillDraft $current): string
    {
        if (! $this->hasAudienceOptions()) {
            return $current->condition;
        }

        return $this->conditionOf($this->conditionsOption(), $this->audience());
    }

    private function editSkill(SkillCatalogue $skills, CommandBus $commands, string $requestId): mixed
    {
        $skill = $this->storedSkill($this->skillNumber(), $skills);
        $skill->assertHasRevision();
        $current = $skill->currentRevision->draft;

        $body = $this->bodyOption();
        $draftSections = $this->draftSections($body, $current);

        $draftCondition = $this->draftCondition($current);

        $draft = new SkillDraft(
            (string) ($this->option('name') ?? $current->name),
            (string) ($this->option('description') ?? $current->description),
            $draftSections,
            $draftCondition,
        );

        $revision = $commands->run(
            new ReviseSkillCommand($requestId, $skill->id, (int) $this->option('expected-revision'), $draft),
        )->get();

        return $this->savedLines($revision);
    }
}
