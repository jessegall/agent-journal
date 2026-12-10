<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use App\Agents\Models\Agent;
use App\Deprecated\Access\Models\User;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Resolvers\Inboxes\InboxResolver;
use App\Inboxes\Commands\JoinInbox\JoinInboxCommand;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Inboxes\Commands\RemoveInboxMembers\RemoveInboxMembersCommand;
use App\Inboxes\Models\Inbox;
use App\Messages\Commands\SendMessage\SendMessageCommand;

/**
 * A team inbox the owner and Builder are attached to, holding one message the owner sent, with Reviewer started but
 * outside it.
 */
trait OpensTeamInboxMessage
{
    private User $owner;

    /**
     * @var array{string, string}
     */
    private array $builder;

    /**
     * @var array{string, string}
     */
    private array $reviewer;

    private Inbox $team;

    private string $messageId;

    protected function setUpOpensTeamInboxMessage(): void
    {
        $this->owner = $this->journal->owner()->ownerUser();
        $this->builder = $this->startedIds('Builder');
        $this->reviewer = $this->startedIds('Reviewer');
        $this->journal->actAsUserId($this->owner->id);

        $this->team = Inbox::query()->findOrFail($this->journal->run(new OpenInboxCommand(
            [ActorReference::of($this->owner), ActorReference::ofClass(Agent::class, $this->builder[0])],
            'Team',
        ))->get()->id);

        $this->messageId = $this->journal->run(new SendMessageCommand($this->team->id, 'Pin me.'))->get()->id;
    }

    /**
     * The agent attached to the team inbox leaves it and the next agent joins in its place.
     */
    private function replaceMember(string $leavingAgentId, string $joiningAgentId): void
    {
        $leaving = ActorReference::ofClass(Agent::class, $leavingAgentId);
        $this->assertTrue(InboxResolver::one($this->team->id)->resolve()->hasActiveMember($leaving));
        $this->journal->run(new RemoveInboxMembersCommand($this->team->id, [$leaving]));
        $joining = ActorReference::ofClass(Agent::class, $joiningAgentId);
        $this->journal->run(new JoinInboxCommand($this->team->id, $joining));
    }

    /**
     * @param  array{string, string}  $agent
     */
    private function asAgent(array $agent): void
    {
        $this->app->forgetScopedInstances();
        $this->journal->actAsAgentIds($agent[0], $agent[1]);
    }

    /**
     * @return array{string, string} the agent id and its session id, for a main agent started under its own name
     */
    private function startedIds(string $name): array
    {
        $session = $this->journal->idleAgent($name)->startSession($name, $name)->sessionCalled($name);

        return [
            $session->agent_id,
            $session->id,
        ];
    }
}
