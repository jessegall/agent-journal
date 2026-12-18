<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Drivers\Codex\AppServerDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\Commands\AssignSubagent\AssignSubagentCommand;
use Domain\Core\Agents\Data\AssignmentData;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;

/**
 * Seeds a parent agent and its journal subagent with their assignment, and plays their programs' hook calls.
 */
trait SeedsAssignments
{
    use SeedsAccounts;

    /**
     * A parent and its journal subagent started about task 7, with the parent's brief as the first message of their
     * inbox: the parent, the child, the inbox's id and the brief's id.
     *
     * @return array{Actor, Actor, string, string}
     */
    private function assignedFamily(): array
    {
        $accountId = $this->codexAccount('Agents');
        $actors = $this->domain(ActorsApi::class);
        $parent = $actors->findOrFail($this->agentOn($accountId)->actorId);
        $child = $actors->findOrFail($this->agentOn($accountId)->actorId);
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Routes']), [$parent, $child]);
        $briefId = $this->asActor($parent, fn (): string => $this->write($inbox->id, 'Read the routes.'));
        $origin = new RunOrigin('run', $parent->getKey(), InboxSubject::of('7'));
        $data = AssignmentData::forRequest($origin, 'Reviewer', 'Routes', 'Read the routes.', 'read', None::create());

        $this->dispatch(new AssignSubagentCommand($parent->getKey(), $child->getKey(), $inbox->id, $briefId, $data));

        return [
            $parent,
            $child,
            $inbox->id,
            $briefId,
        ];
    }

    /**
     * Writes the text in the inbox as the actor signed in, and gives the message's id.
     */
    private function write(string $inboxId, string $body): string
    {
        $data = CreateMessageData::from(['body' => $body]);

        return $this->domain(InboxesApi::class)->createMessage($inboxId, $data)->id;
    }

    /**
     * Opens a run of the actor's program in the chat of the inbox.
     */
    private function openRun(Actor $actor, string $inboxId): void
    {
        $token = DriverRun::hashOf('token-'.$inboxId);
        $type = DriverRunType::Terminal;

        $this->dispatch(new CreateDriverRunCommand($actor->getKey(), $inboxId, $token, AppServerDriver::class, $type));
    }

    /**
     * The answer to the actor's program asking to use the shell.
     */
    private function toolRequestOf(Actor $actor): HookResponse
    {
        $call = new HookCall('PreToolUse', [], ToolType::Shell, toolName: new Some('Bash'));

        return $this->asActor($actor, fn (): HookResponse => $this->dispatch(new ListenHookCommand($actor->getKey(), $call)));
    }

    /**
     * The answer to the actor's program starting a session.
     */
    private function sessionStartOf(Actor $actor): HookResponse
    {
        $call = HookCall::ofHookType(HookType::SessionStarted);

        return $this->asActor($actor, fn (): HookResponse => $this->dispatch(new ListenHookCommand($actor->getKey(), $call)));
    }
}
