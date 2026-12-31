<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Concerns;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Dto\AgentChoice;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\CurrentRun;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Commands\DismissAgent\DismissAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\BesideRun;
use Domain\Core\Agents\Dto\StartedAgent;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Terminals\Data\TerminalAgentStartData;
use Domain\Terminals\Dto\AtPreviousHost;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\LocalAgentQueue;
use Domain\Terminals\Tests\Support\AssignedChild;

/**
 * Dispatches child agents of an agent that works in a terminal, which that terminal starts on the user's machine.
 */
trait DispatchesLocalAgents
{
    use StartsTerminalChats;

    /**
     * The chat of an agent that works in a terminal.
     */
    private function startedParent(bool $skipsPermissions = false): TerminalChat
    {
        $run = $this->startedClaudeChat(skipsPermissions: $skipsPermissions);

        return TerminalChat::query()->forAgent($run->actorId)->sole();
    }

    /**
     * Has the agent of the chat report and its program end, after which its work is over, and dismisses it.
     *
     * @param  TerminalChat  $chat
     */
    private function dismissAgentOf(TerminalChat $chat): void
    {
        $inboxes = $this->domain(InboxesApi::class);

        $this->asActor($chat->agent_actor_id, static fn () => $inboxes->send($chat->inbox_id, 'The work is done.'));

        $this->dispatch(new EndDriverRunCommand($chat->driver_run_id));
        $this->dispatch(new DismissAgentCommand($this->agentIdOf($chat)));
    }

    /**
     * The id of the agent of the chat.
     *
     * @param  TerminalChat  $chat
     * @return string
     */
    private function agentIdOf(TerminalChat $chat): string
    {
        return $this->domain(AgentsApi::class)
            ->findMany(AgentFilters::forActors($chat->agent_actor_id))
            ->sole()
            ->id;
    }

    /**
     * The child agent the parent's terminal is asked to start, on a new profile and with work of the parent.
     *
     * @param  TerminalChat  $parent
     * @param  list<string>  $tools
     * @param  AccountProvider  $provider
     * @param  string  $model
     * @param  string  $role
     * @param  bool  $startsAgents  whether the profile lets it start agents of its own
     * @return AssignedChild
     */
    private function dispatchedBy(
        TerminalChat $parent,
        array $tools = ['read'],
        AccountProvider $provider = new CodexAccountProvider(),
        string $model = 'gpt-6-luna',
        string $role = 'Ada',
        bool $startsAgents = false,
    ): AssignedChild {
        $profile = $this->dispatch(new CreateProfileCommand(CreateProfileData::new(
            name: 'Critic',
            driver: $provider,
            model: $model,
            brief: 'Judge it.',
            effort: 'low',
            access: ProfileAccessData::from(['tools' => $tools, 'canStartAgents' => $startsAgents]),
        )));

        $agents = $this->domain(AgentsApi::class);
        $place = new BesideRun($parent->driverRun->asResource()->origin(), in_array('write', $tools, true));

        $dispatch = function () use ($parent, $profile, $agents, $place, $provider, $model, $role): AssignedChild {
            $this->app->make(CurrentRun::class)->enter($parent->driverRun->asResource());

            $started = $agents
                ->start($place, new AgentChoice($provider, $model, 'low'), $role, role: new Some($role))
                ->conversation();

            $this->domain(ProfilesApi::class)->addAgent($profile->id, $started->agentActorId);

            $host = $agents->findFirst(AgentFilters::forActors($parent->agent_actor_id))->get();
            $child = $agents->findFirst(AgentFilters::forActors($started->agentActorId))->get();
            $digest = hash('sha256', $child->id);

            $agents->assign(
                $host->id,
                $child->id,
                $started->inbox->id,
                'Judge the plan.',
                $parent->driverRun->subject,
                $digest,
                $digest,
                $provider->key(),
                $model,
                'low',
                'direct',
            );

            return new AssignedChild($child->id, $started->inbox->id);
        };

        return $this->asActor($parent->agent_actor_id, $dispatch);
    }

    /**
     * Asks for the agent of the chat to go on where it ran, as the chat stands now.
     *
     * @param  TerminalChat  $chat
     * @return StartedAgent
     */
    private function startAgain(TerminalChat $chat): StartedAgent
    {
        $chat->refresh();

        return $this->resumeAt(new AtPreviousHost($chat->id, $chat->driver_run_id, $chat->version), $chat);
    }

    /**
     * Asks for the agent of the chat to go on at the place.
     *
     * @param  AtPreviousHost  $place
     * @param  TerminalChat  $chat
     * @return StartedAgent
     */
    private function resumeAt(AtPreviousHost $place, TerminalChat $chat): StartedAgent
    {
        return $this->domain(AgentsApi::class)->resume($place, $this->agentIdOf($chat), $chat->inbox_id);
    }

    /**
     * The child agents that wait for the parent's terminal to start them.
     *
     * @param  TerminalChat  $parent
     * @return list<TerminalAgentStartData>
     */
    private function startsOf(TerminalChat $parent): array
    {
        return $this->app->make(LocalAgentQueue::class)->take($parent->agent_actor_id);
    }
}
