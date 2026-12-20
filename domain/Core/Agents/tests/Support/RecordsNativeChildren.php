<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Drivers\Claude;
use App\Drivers\Codex;
use App\Engine\Drivers\Contracts\ProviderHookProtocol;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;

/**
 * Seeds a host agent with a run of Claude Code or Codex, and plays the hook calls those drivers were recorded making
 * when they started and stopped a native child.
 */
trait RecordsNativeChildren
{
    use SeedsAccounts;

    /**
     * A new host agent.
     */
    private function host(): AgentResource
    {
        return $this->agentOn($this->codexAccount('Host'));
    }

    /**
     * The id of a terminal run of the host's driver, Claude Code or Codex, in the folder when one is given.
     *
     * @param  string  $hostActorId
     * @param  string  $driver
     * @param  Option<string>  $folder
     * @param  Option<string>  $folderKey
     * @return string
     */
    private function runOf(
        string $hostActorId,
        string $driver,
        Option $folder = new None(),
        Option $folderKey = new None(),
    ): string {
        $driver = $driver === 'claude' ? Claude\StreamJsonDriver::class : Codex\AppServerDriver::class;
        $tokenHash = DriverRun::hashOf('token-'.$driver);

        $command = new CreateDriverRunCommand(
            $hostActorId,
            '7',
            $tokenHash,
            $driver,
            DriverRunType::Terminal,
            workingFolder: $folder,
            folderKey: $folderKey,
        );

        return $this->dispatch($command)->id;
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
     * The newest subagent started in the chat.
     */
    private function newestSubagentIn(string $inboxId): AgentResource
    {
        return Agent::query()->inSubject(InboxSubject::of($inboxId))->newestNumberFirst()->firstOrFail()->asResource();
    }

    /**
     * Plays the recorded hook call of the driver on the run, for the child the id names.
     */
    private function play(string $runId, string $driver, string $name, string $childId = 'agent-redacted'): void
    {
        $json = (string) file_get_contents(base_path("tests/Recordings/Hooks/{$driver}-hooks.json"));

        $recording = json_decode(
            $json,
            true,
        );

        $payload = $recording['payloads'][$name];

        if (array_key_exists('agent_id', $payload)) {
            $payload['agent_id'] = $childId;
        }

        $call = $this->protocolOf($driver)->callOf($payload, None::create());

        $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));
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
