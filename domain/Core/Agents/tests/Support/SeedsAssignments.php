<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Drivers\Codex\AppServerDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Commands\DismissAgent\DismissAgentCommand;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;

/**
 * Seeds a parent agent and its journal child agent with their assignment, and plays their drivers' hook calls.
 */
trait SeedsAssignments
{
    use SeedsAccounts;
    use SeedsInbox;

    /**
     * A parent and its journal child agent started about a task, with the parent's brief as the first message of their
     * inbox: the parent, the child, the inbox's id and the brief's id.
     *
     * @param  Option<AgentResource>  $child  one on Codex when left out
     * @param  string  $brief  what the parent first writes to the child
     * @return array{AgentResource, AgentResource, string, string}
     */
    private function assignedFamily(Option $child = new None(), string $brief = 'Read the routes.'): array
    {
        $accountId = $this->codexAccount('Agents');
        $parent = $this->agentOn($accountId);
        $child = $child->getOrCall(fn (): AgentResource => $this->agentOn($accountId));
        $inbox = $this->openInbox('Routes', [$parent, $child]);

        $data = AssignmentReceiptData::new(
            InboxSubject::of('7'),
            hash('sha256', 'request'),
            hash('sha256', $brief),
        );

        $command = new AssignAgentCommand($parent->id, $child->id, $inbox->id, $brief, $data);
        $messageId = $this->asActor($parent, fn (): string => $this->dispatch($command)->messageId);

        return [$parent, $child, $inbox->id, $messageId];
    }

    /**
     * A child agent the parent started in a chat of the two.
     */
    private function childOf(AgentContract $parent): AgentResource
    {
        $child = $this->agentOn($this->codexAccount('More agents'));
        $inbox = $this->openInbox('Tests', [$parent, $child]);
        $digest = hash('sha256', $child->id);
        $data = AssignmentReceiptData::new(InboxSubject::of('7'), $digest, $digest);
        $command = new AssignAgentCommand($parent->id, $child->id, $inbox->id, 'Read the tests.', $data);

        $this->asActor($parent, fn () => $this->dispatch($command));

        return $child;
    }

    /**
     * Has the child report in the chats it is in, which ends its work, and dismisses it.
     */
    private function dismissAfterReport(AgentResource $child): void
    {
        $inboxes = $this->domain(InboxesApi::class)->findMany(InboxFilters::forActor($child));

        foreach ($inboxes as $inbox) {
            $this->asActor($child, fn (): string => $this->write($inbox->id, 'The work is done.'));
        }

        $this->dispatch(new DismissAgentCommand($child->id));
    }

    /**
     * Writes the text in the inbox as the actor signed in, and gives the message's id.
     */
    private function write(string $inboxId, string $body): string
    {
        return $this->domain(InboxesApi::class)->send($inboxId, $body)->id;
    }

    /**
     * Replies to the message in the inbox as the actor signed in, and gives the id of the reply.
     */
    private function replyTo(string $inboxId, string $body, string $messageId, bool $isReplyRequested = false): string
    {
        $data = CreateMessageData::new($body)->withAnswerRequested($isReplyRequested);

        return $this->dispatch(new CreateMessageCommand($inboxId, $data, repliesToMessageId: new Some($messageId)))->id;
    }

    /**
     * Opens a run of the actor's driver in the chat of the inbox.
     */
    private function openRun(Actor $actor, string $inboxId, DriverRunType $type = DriverRunType::Terminal): void
    {
        $tokenHash = DriverRun::hashOf('token-'.$inboxId);

        $this->dispatch(
            new CreateDriverRunCommand($actor->actorId(), $inboxId, $tokenHash, AppServerDriver::class, $type),
        );
    }

    /**
     * The answer to the actor's driver asking to use the shell.
     *
     * @param  Actor  $actor
     * @param  array<string, mixed>  $payload  what else the hook carries
     * @return HookResponse
     */
    private function toolRequestOf(Actor $actor, array $payload = []): HookResponse
    {
        $call = new HookCall('PreToolUse', $payload, ToolType::Shell, toolName: new Some('Bash'));

        return $this->asActor(
            $actor,
            fn (): HookResponse => $this->dispatch(new ListenHookCommand($actor->actorId(), $call)),
        );
    }

    /**
     * The answer to the actor's driver starting a session.
     */
    private function sessionStartOf(Actor $actor): HookResponse
    {
        $call = HookCall::ofHookType(HookType::SessionStarted);

        return $this->asActor(
            $actor,
            fn (): HookResponse => $this->dispatch(new ListenHookCommand($actor->actorId(), $call)),
        );
    }
}
