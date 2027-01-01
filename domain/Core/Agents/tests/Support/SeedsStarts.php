<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\StartStep;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\RecordAgentStart\RecordAgentStartCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Dto\StartObservation;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\AgentStartType;
use Domain\Core\Agents\Enums\StartCause;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\WritesRecords;

/**
 * Seeds agents that start for a chat with a user.
 */
trait SeedsStarts
{
    use SeedsInbox;

    /**
     * An agent whose first start for a new chat with the user is at the step.
     */
    protected function agentStartingAt(StartStep $step, Actor $user): AgentResource
    {
        $data = CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada');
        $agent = $this->dispatch(new CreateAgentCommand($this->accountId(), $data));
        $inbox = $this->openInbox('Talk', [$user, $agent]);

        $this->startFor($agent, $inbox->id, StartObservation::running([$step], StartCause::First));

        return $agent;
    }

    /**
     * Agents their driver started itself, which a runner claims, each at the step for a chat with the user.
     *
     * @return list<AgentResource>
     */
    #[WritesRecords('only a recorded hook of a driver makes a native agent, one at a time')]
    protected function claimedAgentsStartingAt(StartStep $step, Actor $user, int $count): array
    {
        $agents = array_map(fn (): AgentResource => $this->agentStartingAt($step, $user), range(1, $count));
        $ids = array_map(static fn (AgentResource $agent): string => $agent->actorId(), $agents);

        DB::table('agents')->whereIn('actor_id', $ids)->update(['start_type' => AgentStartType::Native->value]);

        return $agents;
    }

    /**
     * Records what was seen of the agent's start for the inbox.
     */
    protected function startFor(Actor $agent, string $inboxId, StartObservation $observation): void
    {
        $this->dispatch(new RecordAgentStartCommand($agent->actorId(), $inboxId, $observation));
    }

    /**
     * The newest start of the agent.
     */
    protected function startOf(Actor $agent): AgentStart
    {
        return AgentStart::query()->forActor($agent)->sole();
    }

    /**
     * Keeps a large set of finished starts in one inbox.
     */
    #[WritesRecords('more starts than commands make in one test')]
    protected function seedFinishedStarts(string $inboxId): void
    {
        $rows = [];

        foreach (range(1, 600) as $number) {
            $rows[] = [
                'id' => (string) Str::ulid(),
                'actor_id' => "finished-{$number}",
                'inbox_id' => $inboxId,
                'cause' => StartCause::First->value,
                'status' => AgentStartStatus::Finished->value,
                'steps' => '[]',
            ];
        }

        DB::table('agent_starts')->insert($rows);
    }
}
