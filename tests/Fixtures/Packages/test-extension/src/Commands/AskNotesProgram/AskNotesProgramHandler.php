<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\AskNotesProgram;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Settings\Settings;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentChangeAccess;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\TestExtension\Data\AskNotesProgramData;
use Domain\TestExtension\Exceptions\NotesRefused;
use Domain\TestExtension\Listeners\KeepProgramAllowance;
use Domain\TestExtension\Models\ProgramAllowance;
use Domain\Toolkits\Contracts\ToolkitsApi;
use Domain\Toolkits\ToolkitsDomain;

#[Handles(AskNotesProgramCommand::class)]
#[RequiresOptionalDomain(ToolkitsDomain::class)]
final readonly class AskNotesProgramHandler extends CommandHandler
{
    public function __construct(
        private ToolkitsApi $toolkits,
        private Settings $settings,
        private AgentsApi $agents,
        private AgentChangeAccess $access,
        private CurrentActor $current,
    ) {}

    /**
     * Asks in the name of the user who switched it on, for who may change the agent; refused while nobody switched it on.
     */
    public function handle(AskNotesProgramData $data): void
    {
        if (! $this->mayChange($data->actor)) {
            throw NotesRefused::notYourAgent();
        }

        $allowance = ProgramAllowance::query()->option();

        if (! $this->settings->switchOf(KeepProgramAllowance::SETTING) || $allowance->isEmpty()) {
            throw NotesRefused::programsOff();
        }

        $this->toolkits->addProgramFor($data->actor, $data->program, $allowance->get()->actor_id);
    }

    /**
     * Whether the one who asks may change the agent of the actor.
     */
    private function mayChange(string $agentActorId): bool
    {
        return $this->agents
            ->findFirst(AgentFilters::forActors($agentActorId))
            ->map(fn (AgentContract $agent): bool => $this->access->mayChange($this->current->actor(), $agent->id))
            ->getOrElse(false);
    }
}
