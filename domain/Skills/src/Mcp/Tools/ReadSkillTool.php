<?php

declare(strict_types=1);

namespace Domain\Skills\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\DisplayDelivery;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Mcp\Attributes\AlwaysLoaded;
use App\Mcp\Attributes\SafeWithOutsiders;
use App\Mcp\Attributes\WholeOutput;
use App\Mcp\CommandTool;
use Domain\Skills\Commands\ReadSkills\ReadSkillsCommand;
use Domain\Skills\Commands\RecordSkillReading\RecordSkillReadingCommand;
use Domain\Skills\Data\SkillReadingData;
use Domain\Skills\Models\Skill;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[WholeOutput]
#[AlwaysLoaded]
#[SafeWithOutsiders]
#[Name('skills_read')]
#[Policy(Skill::class, Authorize::Read)]
#[Description('skills.mcp.tools.read.description')]
final class ReadSkillTool extends CommandTool
{
    protected string $command = ReadSkillsCommand::class;

    public function __construct(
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
        return [
            'skill' => $schema->anyOf([$schema->string(), $schema->array()->items($schema->string())])
                ->description(__('skills.mcp.tools.read.skill.description'))
                ->required(),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        return parent::commandFor(new Request(['skills' => Arr::wrap($request->get('skill'))]));
    }

    /**
     * Each skill with the body of the version the agent has in use, recorded as read for the chat of its run; one that
     * was asked for alone by itself.
     */
    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        assert(is_array($result));

        foreach ($result as $reading) {
            $this->offerReading($reading);
        }

        if (count($result) === 1) {
            return $result[0];
        }

        return $result;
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
