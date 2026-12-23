<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Concerns;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Sessions\CurrentRun;
use Domain\Delegation\Commands\DispatchAgent\DispatchAgentCommand;
use Domain\Delegation\Data\DispatchAgentData;
use Domain\Delegation\Data\DispatchedAgentData;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Terminals\Data\TerminalSubagentStartData;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\LocalSubagentQueue;
use Spatie\LaravelData\Optional;

/**
 * Dispatches subagents of an agent that works in a terminal, which that terminal starts on the user's machine.
 */
trait DispatchesLocalSubagents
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
     * @param  TerminalChat  $parent
     * @param  list<string>  $tools
     * @param  string|Optional  $imageId
     * @param  AccountProvider  $provider
     * @param  string  $model
     * @param  string  $role
     * @return DispatchedAgentData
     */
    private function dispatchedBy(
        TerminalChat $parent,
        array $tools = ['read'],
        string|Optional $imageId = new Optional(),
        AccountProvider $provider = new CodexAccountProvider(),
        string $model = 'gpt-6-luna',
        string $role = 'Ada',
    ): DispatchedAgentData {
        $profile = $this->dispatch(new CreateProfileCommand(CreateProfileData::new(
            name: 'Critic',
            driver: $provider,
            model: $model,
            brief: 'Judge it.',
            effort: 'low',
            access: ProfileAccessData::from(['tools' => $tools]),
        )));

        $data = DispatchAgentData::new($role, 'Judge the plan.', image: $imageId);

        return $this->asActor($parent->agent_actor_id, function () use ($parent, $profile, $data): DispatchedAgentData {
            $this->app->make(CurrentRun::class)->enter($parent->driverRun->asResource());

            return $this->dispatch(new DispatchAgentCommand($profile->id, $data));
        });
    }

    /**
     * The subagents that wait for the parent's terminal to start them.
     *
     * @param  TerminalChat  $parent
     * @return list<TerminalSubagentStartData>
     */
    private function startsOf(TerminalChat $parent): array
    {
        return $this->app->make(LocalSubagentQueue::class)->take($parent->agent_actor_id);
    }
}
