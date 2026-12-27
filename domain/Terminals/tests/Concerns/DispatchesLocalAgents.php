<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Concerns;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\CurrentRun;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Commands\DismissAgent\DismissAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Dto\AgentStartOptions;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Terminals\Data\TerminalAgentStartData;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Runners\LocalAgentStarter;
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
    private function startedParent(): TerminalChat
    {
        $run = $this->startedClaudeChat();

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
     * @return AssignedChild
     */
    private function dispatchedBy(
        TerminalChat $parent,
        array $tools = ['read'],
        AccountProvider $provider = new CodexAccountProvider(),
        string $model = 'gpt-6-luna',
        string $role = 'Ada',
    ): AssignedChild {
        $profile = $this->dispatch(new CreateProfileCommand(CreateProfileData::new(
            name: 'Critic',
            driver: $provider,
            model: $model,
            brief: 'Judge it.',
            effort: 'low',
            access: ProfileAccessData::from(['tools' => $tools]),
        )));

        $agents = $this->domain(AgentsApi::class);
        $starter = $this->app->make(LocalAgentStarter::class);
        $options = new AgentStartOptions($provider, $model, 'low', $role, in_array('write', $tools, true));

        return $this->asActor($parent->agent_actor_id, function () use ($parent, $profile, $agents, $starter, $options): AssignedChild {
            $this->app->make(CurrentRun::class)->enter($parent->driverRun->asResource());

            $started = $starter->start($parent->agent_actor_id, $options);

            $this->domain(ProfilesApi::class)->addAgent($profile->id, $started->agentActorId);

            $host = $agents->findFirst(AgentFilters::forActors($parent->agent_actor_id))->get();
            $child = $agents->findFirst(AgentFilters::forActors($started->agentActorId))->get();
            $digest = hash('sha256', $child->id);
            $receipt = AssignmentReceiptData::new(
                $parent->driverRun->subject,
                $digest,
                $digest,
                $options->provider->key(),
                $options->model,
                $options->effort,
            );

            $agents->assign($host->id, $child->id, $started->inbox->id, 'Judge the plan.', $receipt);

            return new AssignedChild($child->id, $started->inbox->id);
        });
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
