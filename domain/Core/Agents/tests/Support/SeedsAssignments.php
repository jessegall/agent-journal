<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Drivers\Codex\AppServerDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\Commands\AssignSubagent\AssignSubagentCommand;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Inboxes\Contracts\InboxesApi;

/**
 * Seeds a parent agent and its journal subagent with their assignment, and plays their drivers' hook calls.
 */
trait SeedsAssignments
{
    use SeedsAccounts;

    /**
     * A parent and its journal subagent started about a task, with the parent's brief as the first message of their
     * inbox: the parent, the child, the inbox's id and the brief's id.
     *
     * @return array{AgentResource, AgentResource, string, string}
     */
    private function assignedFamily(): array
    {
        $accountId = $this->codexAccount('Agents');
        $parent = $this->agentOn($accountId);
        $child = $this->agentOn($accountId);
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Routes', members: [$parent, $child]);

        $data = AssignmentReceiptData::new(
            InboxSubject::of('7'),
            hash('sha256', 'request'),
            hash('sha256', 'Read the routes.'),
        );

        $command = new AssignSubagentCommand($parent->id, $child->id, $inbox->id, 'Read the routes.', $data);
        $messageId = $this->asActor($parent, fn (): string => $this->dispatch($command)->messageId);

        return [$parent, $child, $inbox->id, $messageId];
    }

    /**
     * A subagent the parent started in a chat of the two.
     */
    private function childOf(AgentResource $parent): AgentResource
    {
        $child = $this->agentOn($this->codexAccount('More agents'));
        $inbox = $this->domain(InboxesApi::class)->create(label: 'Tests', members: [$parent, $child]);
        $digest = hash('sha256', $child->id);
        $data = AssignmentReceiptData::new(InboxSubject::of('7'), $digest, $digest);
        $command = new AssignSubagentCommand($parent->id, $child->id, $inbox->id, 'Read the tests.', $data);

        $this->asActor($parent, fn () => $this->dispatch($command));

        return $child;
    }

    /**
     * Writes the text in the inbox as the actor signed in, and gives the message's id.
     */
    private function write(string $inboxId, string $body): string
    {
        return $this->domain(InboxesApi::class)->send($inboxId, $body)->id;
    }

    /**
     * Opens a run of the actor's driver in the chat of the inbox.
     */
    private function openRun(Actor $actor, string $inboxId): void
    {
        $tokenHash = DriverRun::hashOf('token-'.$inboxId);
        $type = DriverRunType::Terminal;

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
