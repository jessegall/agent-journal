<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\AddAgentProgram;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Catalogue\ToolkitManifestReader;
use Domain\Toolkits\Commands\Concerns\AnswersAgentProgram;
use Domain\Toolkits\Commands\Concerns\StartsImageBuild;
use Domain\Toolkits\Data\AgentProgramData;
use Domain\Toolkits\Data\ProgramWaitData;
use Domain\Toolkits\Images\BuildTargetResolver;
use Domain\Toolkits\Jobs\RequestToolkitImageBuild;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Support\AgentProgramReader;
use Domain\Toolkits\Support\AllowedAgentReader;
use Domain\Toolkits\Support\ProgramReader;
use Domain\Toolkits\Support\ToolkitChoiceReader;
use Generator;

#[Handles(AddAgentProgramCommand::class)]
final readonly class AddAgentProgramHandler extends CommandHandler
{
    use AnswersAgentProgram;
    use StartsImageBuild;

    public function __construct(
        private AllowedAgentReader $allowed,
        private ProgramReader $programs,
        private ToolkitChoiceReader $choices,
        private ActorResolver $actors,
        private AccountProviderRegistry $providers,
        private ToolkitManifestReader $manifests,
        private BuildTargetResolver $targets,
        private AgentProgramReader $agents,
    ) {}

    /**
     * Builds an image of the agent's own with the program added; one the agent has already, or waits for, is kept.
     *
     * @param  AddAgentProgramCommand  $command
     * @return Generator<int, RequestToolkitImageBuild|RunToolkitBuild, mixed, void>
     */
    public function handle(AddAgentProgramCommand $command): Generator
    {
        $agent = $this->allowed->requireAgent($command->agentActorId, $command->allowedByActorId);
        $program = $this->programs->entryOf($command->program);
        $current = $this->choices->imageOfActor($agent->actorId);

        foreach ($current as $image) {
            if ($image->offers($program->key)) {
                $held = new AgentProgramData($agent->actorId, $program->key, $command->allowedByActorId);

                $image->sayProgramHeld($held);

                return;
            }
        }

        $made = ToolkitImage::query()->madeFor($agent->actorId, $program->key)->option();

        foreach ($made as $image) {
            if ($image->is_program_awaited) {
                return;
            }
        }

        $toolkit = $this->programs->toolkitHolding($program->asResource());
        $toolkits = $this->toolkitsWith($agent->actorId, $toolkit, $current);

        $image = $made->getOrCall(fn (): ToolkitImage => ToolkitImage::createForProgram(
            $this->actors->actorOf($agent->actorId),
            $agent->name,
            $program,
        ));

        $driver = $this->providers->ofDriver($agent->driver)->key();

        $image->awaitProgram(new ProgramWaitData($toolkits, $driver, $command->allowedByActorId));

        yield from $this->startBuildOf($image);

        $this->answerProgramOf($image, $this->agents);
    }

    /**
     * The toolkits of the agent's image, those of the programs it still waits for, and the new one.
     *
     * @param  string  $agentActorId
     * @param  string  $toolkit
     * @param  Option<ToolkitImage>  $current
     * @return list<string>
     */
    private function toolkitsWith(string $agentActorId, string $toolkit, Option $current = new None()): array
    {
        $toolkits = [];

        foreach ($current as $image) {
            $toolkits = $image->heldToolkits();
        }

        foreach (ToolkitImage::query()->awaitingProgramFor($agentActorId)->get() as $waiting) {
            $toolkits = [...$toolkits, ...$waiting->toolkits];
        }

        return array_values(array_unique([...$toolkits, $toolkit]));
    }
}
