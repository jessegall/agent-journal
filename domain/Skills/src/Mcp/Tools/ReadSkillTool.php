<?php

declare(strict_types=1);

namespace Domain\Skills\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\DisplayDelivery;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Mcp\CommandTool;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Skills\Commands\ReadSkill\ReadSkillCommand;
use Domain\Skills\Commands\RecordSkillReading\RecordSkillReadingCommand;
use Domain\Skills\Data\SkillReadingData;
use Domain\Skills\Models\Skill;
use Domain\Skills\Publishing\PinnedSkillReader;
use Domain\Skills\Resources\SkillResource;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('skills_read')]
#[Description('skills.mcp.tools.read.description')]
final class ReadSkillTool extends CommandTool
{
    protected string $command = ReadSkillCommand::class;

    public function __construct(
        private readonly CurrentActor $current,
        private readonly PinnedSkillReader $pinnedSkills,
        private readonly AgentsApi $agents,
        private readonly CurrentRun $run,
        private readonly CommandBus $commands,
        private readonly DisplayDelivery $delivery,
    ) {}

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return ['skill' => $schema->string()->description(__('skills.mcp.tools.read.skill.description'))->required()];
    }

    /**
     * The skill with the body of the version the agent has in use, recorded as read for the chat of its run.
     */
    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        assert($result instanceof SkillResource);

        $actorId = $this->current->actor()->actorId();
        $reading = $this->pinnedSkills->readingOf($actorId, $result);

        $this->agents->linkRecord(RecordReference::to(Skill::class, $result->id), $actorId);

        $this->offerReading($reading);

        return $reading;
    }

    /**
     * Records the committed reading for the run behind the request; a failure to show it never undoes the read.
     */
    private function offerReading(SkillReadingData $reading): void
    {
        foreach ($this->run->origin() as $origin) {
            $command = new RecordSkillReadingCommand($origin, (string) Str::ulid(), $reading);

            $this->delivery->attempt(RecordSkillReadingCommand::class, fn () => $this->commands->dispatch($command));
        }
    }
}
