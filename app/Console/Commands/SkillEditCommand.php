<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Bus\Contracts\CommandBus;
use App\Console\Concerns\NamesStoredSkill;
use App\Console\Concerns\PrintsSkillRefusals;
use App\Console\Concerns\ReadsAudienceOptions;
use App\Skills\Commands\ReviseSkill\ReviseSkillCommand;
use App\Skills\Dtos\SectionDraft;
use App\Skills\Dtos\SkillDraft;
use App\Skills\SkillAuthoringService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Saves a new revision of a stored skill against the revision you read; what you leave out stays as it was.
 */
final class SkillEditCommand extends Command
{
    use NamesStoredSkill;
    use PrintsSkillRefusals;
    use ReadsAudienceOptions;

    protected $signature = 'skill:edit {number : The skill number or key} {--expected-revision= : The revision you read} {--name=} {--description=} {--body= : The Markdown body, - to read it from standard input} {--conditions= : The condition as JSON} {--profile=*} {--base=*} {--driver=*} {--provider=*} {--ability=*} {--request-id= : Send again under the id a failed attempt printed}';

    protected $description = 'Save a new revision of a stored skill';

    public function handle(SkillAuthoringService $console, CommandBus $commands): int
    {
        $requestId = (string) ($this->option('request-id') ?? Str::ulid());
        $this->line("Request id: {$requestId}");

        return $this->printRefusals($console, fn (): mixed => $this->editSkill($console, $commands, $requestId));
    }

    /**
     * @return list<SectionDraft>
     */
    private function draftSections(string|null $body, SkillDraft $current, SkillAuthoringService $console): array
    {
        if ($body === null) {
            return $current->sections;
        }

        return $console->sectionsOf($body);
    }

    private function draftCondition(SkillAuthoringService $console, SkillDraft $current): string
    {
        if (! $this->hasAudienceOptions()) {
            return $current->condition;
        }

        return $console->conditionOf($this->conditionsOption(), $this->audience());
    }

    private function editSkill(SkillAuthoringService $console, CommandBus $commands, string $requestId): mixed
    {
        $skill = $console->storedSkill($this->skillNumber());
        $skill->assertCurrentRevisionExists();
        $current = $skill->currentRevision->draft;

        $body = $this->bodyOption();
        $draftSections = $this->draftSections($body, $current, $console);

        $draftCondition = $this->draftCondition($console, $current);

        $draft = new SkillDraft(
            (string) ($this->option('name') ?? $current->name),
            (string) ($this->option('description') ?? $current->description),
            $draftSections,
            $draftCondition,
        );

        $revision = $commands->run(
            new ReviseSkillCommand(
                skill: $skill->id,
                expectedRevision: (int) $this->option('expected-revision'),
                requestId: $requestId,
                draft: $draft,
            ),
        )->get();

        return $console->savedLines($revision);
    }
}
