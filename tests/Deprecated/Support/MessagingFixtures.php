<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support;

use App\Deprecated\Access\Models\User;
use App\Deprecated\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Deprecated\Support\Assign\AssigneeIdentity;
use Tests\Deprecated\Support\CommitsHookRecords;

/**
 * The messaging fixtures a test of messages shares: the owner, two started agents and the methods that act as each.
 */
trait MessagingFixtures
{
    use CommitsHookRecords;

    public const array MESSAGING_TABLES = [
        'settings_records',
        'users',
        'agents',
        'agent_sessions',
        'session_tokens',
        'agent_stacks',
        'inboxes',
        'inbox_members',
        'assignments',
        'shell_receipts',
        'messages',
        'message_reads',
        'questions',
        'links',
        'notification_occurrences',
        'notification_scopes',
        'notification_receipts',
        'notification_changes',
    ];

    protected User $owner;

    protected AgentSession $builder;

    protected AgentSession $reviewer;

    /**
     * The owner as the configured owner and two started agents, Builder and Reviewer, with the owner acting.
     */
    protected function setUpMessaging(): void
    {
        $this->owner = $this->journal->owner()->ownerUser();
        $this->builder = $this->start('Builder');
        $this->reviewer = $this->start('Reviewer');
        $this->asOwner();
    }

    protected function asOwner(): void
    {
        $this->app->forgetScopedInstances();
        $this->journal->actAsUserId($this->owner->id);
    }

    protected function asAgent(AgentSession $session): void
    {
        $this->app->forgetScopedInstances();
        $this->journal->actAsAgentIds($session->agent_id, $session->id);
    }

    protected function ownerInboxId(): string
    {
        return $this->journal->inboxes()->defaultOf(ActorReference::of($this->owner))->id;
    }

    protected function inboxIdOf(AgentSession $session): string
    {
        return $this->journal->inboxes()->defaultOf($this->actorOf($session))->id;
    }

    /**
     * The inbox the owner and the session's agent share, both attached.
     */
    protected function pairInboxIdOf(AgentSession $session): string
    {
        return $this->journal->inboxes()->shared(ActorReference::of($this->owner), $this->actorOf($session))->id;
    }

    protected function actorOf(AgentSession $session): ActorReference
    {
        return ActorReference::ofClass(Agent::class, $session->agent_id);
    }

    protected function assigneeOf(AgentSession $session): AssigneeIdentity
    {
        return AssigneeIdentity::ofActorReference($this->actorOf($session));
    }

    /**
     * The owner sends a message to an inbox it is attached to and is given its message id.
     */
    protected function ownerSends(string $inboxId, string $body): string
    {
        return $this->journal->run(new SendMessageCommand($inboxId, $body))->get()->id;
    }

    private function start(string $name): AgentSession
    {
        return $this->journal->idleAgent($name)->startSession($name, $name)->sessionCalled($name);
    }
}
