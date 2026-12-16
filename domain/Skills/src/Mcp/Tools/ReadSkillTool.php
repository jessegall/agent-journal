<?php

declare(strict_types=1);

namespace Domain\Skills\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Mcp\CommandTool;
use Domain\Skills\Commands\ReadSkill\ReadSkillCommand;
use Domain\Skills\Publishing\PinnedSkillReader;
use Domain\Skills\Resources\SkillResource;
use Domain\Skills\Support\SkillReadingRecorder;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('skills.mcp.tools.read.description')]
final class ReadSkillTool extends CommandTool
{
    protected string $name = 'skills_read';

    protected string $command = ReadSkillCommand::class;

    public function __construct(
        private readonly CurrentActor $current,
        private readonly PinnedSkillReader $pinnedSkills,
        private readonly SkillReadingRecorder $readings,
    ) {}

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'skill' => $schema->string()->description(__('skills.mcp.tools.read.skill.description'))->required(),
        ];
    }

    /**
     * The skill with the body of the version the agent has in use, recorded as read for the chat of its run.
     */
    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        assert($result instanceof SkillResource);

        $reading = $this->pinnedSkills->readingOf($this->current->actor()->getKey(), $result);

        $this->readings->offer($reading);

        return $reading;
    }
}
