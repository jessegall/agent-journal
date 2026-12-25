<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Drivers\Claude;
use App\Drivers\Codex;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\ProviderHookProtocol;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\OpenObservedRun\OpenObservedRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunResource;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;

/**
 * Seeds a host agent with a run of Claude Code or Codex, and plays the hook calls those drivers were recorded making
 * when they started and stopped a native child.
 */
trait RecordsNativeChildren
{
    use SeedsAccounts;
    use SeedsInbox;

    /**
     * The few words Claude Code was recorded giving for the work of its child.
     */
    protected const string RECORDED_TITLE = 'Reply with the word pear';

    /**
     * The work Claude Code was recorded giving its child.
     */
    protected const string RECORDED_WORK = "Reply with exactly the single word: pear\n\nDo not use any tools. Do not add anything else.";

    /**
     * A new host agent.
     */
    private function host(): AgentResource
    {
        return $this->agentOn($this->codexAccount('Host'));
    }

    /**
     * A new host agent on an account of the provider, Claude Code or Codex.
     */
    private function hostOn(string $provider): AgentResource
    {
        if ($provider === 'codex') {
            return $this->host();
        }

        $accountId = $this->heldAccount(new Claude\ClaudeAccountProvider(), 'Host');
        $data = CreateAgentData::new(driver: Claude\StreamJsonDriver::class, model: 'haiku', effort: 'low');

        return $this->dispatch(new CreateAgentCommand($accountId, $data));
    }

    /**
     * The id of a run of the host's driver, Claude Code or Codex, at a terminal unless another type is given, in the
     * folder when one is given.
     *
     * @param  string  $hostActorId
     * @param  string  $driver
     * @param  Option<string>  $folder
     * @param  Option<string>  $folderKey
     * @param  DriverRunType  $type
     * @return string
     */
    private function runOf(
        string $hostActorId,
        string $driver,
        Option $folder = new None(),
        Option $folderKey = new None(),
        DriverRunType $type = DriverRunType::Terminal,
    ): string {
        $driver = $this->driverOf($driver);
        $tokenHash = DriverRun::hashOf('token-'.$driver);

        $command = new CreateDriverRunCommand(
            $hostActorId,
            '7',
            $tokenHash,
            $driver,
            $type,
            workingFolder: $folder,
            folderKey: $folderKey,
        );

        return $this->dispatch($command)->id;
    }

    /**
     * The token of the run the trait makes for the provider's driver.
     */
    private function tokenOf(string $provider): string
    {
        return 'token-'.$this->driverOf($provider);
    }

    /**
     * The driver the runs of the provider are on.
     *
     * @param  string  $provider
     * @return class-string<Driver>
     */
    private function driverOf(string $provider): string
    {
        return $provider === 'claude' ? Claude\StreamJsonDriver::class : Codex\AppServerDriver::class;
    }

    /**
     * The one native child the host's Claude Code started in the run.
     */
    private function startedChildOf(AgentResource $host, string $runId): AgentResource
    {
        $this->play($runId, 'claude', 'subagent start');

        return Agent::query()->findOrFail($host->id)->allChildren()->sole()->asResource();
    }

    /**
     * The run of the native child itself, in the run of the driver that started it.
     */
    private function observedRunOf(AgentResource $child, string $hostRunId): DriverRunResource
    {
        $agent = Agent::query()->with('parent')->findOrFail($child->id);
        $actors = $this->app->make(ActorResolver::class);
        $inboxId = $this->domain(InboxesApi::class)->openDirect(
            $actors->actorOf($agent->actor_id),
            $actors->actorOf($agent->parent->actor_id),
        )->id;

        return $this->dispatch(
            new OpenObservedRunCommand($agent->actor_id, $hostRunId, $inboxId, $agent->native_key->get()),
        );
    }

    /**
     * Works on as a native child whose host started it in a new chat with the signed-in user, and gives the ids of
     * that chat and of the host's actor.
     *
     * @return array{string, string}
     */
    private function workAsChildInUserChat(): array
    {
        $host = $this->host();
        $hostActor = $this->app->make(ActorResolver::class)->actorOf($host->actorId);
        $chatId = $this->openInbox('Talk', $this->actor(), $hostActor)->id;
        $hostRunId = $this->workInRun($hostActor, $chatId)->id;
        $child = $this->startedChildOf($host, $hostRunId);
        $run = $this->observedRunOf($child, $hostRunId);

        $this->current()->actAs($this->app->make(ActorResolver::class)->actorOf($child->actorId));
        $this->app->make(CurrentRun::class)->enter($run);

        return [$chatId, $host->actorId];
    }

    /**
     * The newest subagent started in the chat.
     */
    private function newestSubagentIn(string $inboxId): AgentResource
    {
        return Agent::query()->inSubject(InboxSubject::of($inboxId))->newestNumberFirst()->firstOrFail()->asResource();
    }

    /**
     * Plays the recorded hook call of the driver on the run, for the child the id names, with the given fields changed.
     *
     * @param  string  $runId
     * @param  string  $driver
     * @param  string  $name
     * @param  string  $childId
     * @param  array<string, mixed>  $changes
     */
    private function play(
        string $runId,
        string $driver,
        string $name,
        string $childId = 'agent-redacted',
        array $changes = [],
    ): void {
        $json = (string) file_get_contents(base_path("tests/Recordings/Hooks/{$driver}-hooks.json"));

        $recording = json_decode(
            $json,
            true,
        );

        $payload = array_replace_recursive($recording['payloads'][$name], $changes);

        if (array_key_exists('agent_id', $payload)) {
            $payload['agent_id'] = $childId;
        }

        $call = $this->protocolOf($driver)->callOf($payload, None::create());

        $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));
    }

    /**
     * Plays the request of the native child to write a new file with one line, and its finish.
     */
    private function writeFile(string $runId, string $path): void
    {
        $request = [
            'tool_name' => 'Write',
            'tool_use_id' => 'toolu-write',
            'tool_input' => [
                'file_path' => $path,
                'content' => 'one',
            ],
        ];

        $finish = [
            ...$request,
            'hook_event_name' => 'PostToolUse',
            'tool_response' => [
                'type' => 'create',
                'filePath' => $path,
                'content' => 'one',
                'structuredPatch' => [],
            ],
        ];

        $this->play($runId, 'claude', 'subagent tool call', changes: $request);
        $this->play($runId, 'claude', 'subagent tool call', changes: $finish);
    }

    /**
     * The hook protocol of the driver.
     */
    private function protocolOf(string $driver): ProviderHookProtocol
    {
        if ($driver === 'claude') {
            return new Claude\HookProtocol();
        }

        return new Codex\HookProtocol();
    }
}
