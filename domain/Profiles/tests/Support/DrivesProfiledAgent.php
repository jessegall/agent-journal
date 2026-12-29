<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ShellCall;
use App\Engine\Options\Some;
use App\Engine\Sessions\Events\FileChangesRecorded;
use App\Engine\Shell\Events\ShellSegmentStopped;
use App\Engine\Shell\Lines\Data\WrappedSegmentData;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Engine\States\Commands\ListenEvent\ListenEventCommand;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Resources\ProfileResource;
use Illuminate\Support\Str;

/**
 * An agent on a profile, driven through its stack: its profile, the files it changes, the commands it runs, and what its
 * stack answers when it asks for a tool or wants to stop.
 */
trait DrivesProfiledAgent
{
    use SeedsProfiles;

    private const array TESTS = [
        'name' => 'Tests',
        'command' => 'composer test:affected',
    ];

    private const array STYLE = [
        'name' => 'Style',
        'command' => 'vendor/bin/pint --test',
    ];

    private Actor $agent;

    /**
     * Puts the agent on a new profile with the access, and gives the profile's id.
     *
     * @param  array<string, bool|list<string>>  $access
     * @return string
     */
    private function limitTo(array $access): string
    {
        return $this->putOnProfile(['access' => $access])->id;
    }

    /**
     * Puts the agent on a new profile with the values.
     *
     * @param  array<string, mixed>  $values
     * @return ProfileResource
     */
    private function putOnProfile(array $values): ProfileResource
    {
        $profile = $this->profile($values);

        $this->dispatch(new AddProfileAgentCommand($profile->id, $this->agent->actorId()));

        return $profile;
    }

    /**
     * The agent's edit tool changes a file.
     */
    private function changeFile(): void
    {
        $call = new HookCall('PostToolUse', [], ToolType::Write, ['src/Task.php'], toolName: new Some('Edit'));

        $this->dispatch(new ListenHookCommand($this->agent->actorId(), $call));
    }

    /**
     * The scan of the agent's folder records a changed file, by whatever tool.
     */
    private function recordChange(): void
    {
        $event = new FileChangesRecorded('run', $this->agent->actorId(), 'inbox:chat', $this->agent->actorId());

        $this->dispatch(new ListenEventCommand($this->agent->actorId(), $event));
    }

    /**
     * The actor runs the command, which ends with the code.
     */
    private function runCommand(
        string $command,
        int $exitCode,
        Actor|null $actor = null,
        bool $isOfNative = false,
    ): void {
        $segment = WrappedSegmentData::from([
            'id' => (string) Str::ulid(),
            'text' => $command,
        ]);

        $runner = $actor ?? $this->agent;

        $this->app->make(ShellSegmentCache::class)
            ->register($runner->actorId(), (string) Str::ulid(), [$segment], $isOfNative);

        $stopped = new ShellSegmentStopped($segment->id, $exitCode, new Some($runner->actorId()));

        $this->dispatch(new ListenEventCommand($this->agent->actorId(), $stopped));
    }

    /**
     * What the agent's stack answers as it wants to stop.
     */
    private function stop(): HookResponse
    {
        $call = new HookCall('Stop', [], ToolType::Other);

        return $this->dispatch(new ListenHookCommand($this->agent->actorId(), $call));
    }

    /**
     * What the agent's stack answers as its driver asks to use the tool.
     *
     * @param  string  $toolName
     * @param  ToolType  $type
     * @param  list<string>  $files
     * @return HookResponse
     */
    private function request(string $toolName, ToolType $type, array $files = []): HookResponse
    {
        $call = new HookCall('PreToolUse', [], $type, $files, toolName: new Some($toolName));

        return $this->dispatch(new ListenHookCommand($this->agent->actorId(), $call));
    }

    /**
     * What the agent's stack answers as its driver asks to run the line in the shell.
     */
    private function runLine(string $command): HookResponse
    {
        $call = new HookCall(
            'PreToolUse',
            [],
            ToolType::Shell,
            [],
            shellCall: new Some(new ShellCall($command)),
            toolName: new Some('Bash'),
        );

        return $this->dispatch(new ListenHookCommand($this->agent->actorId(), $call));
    }

    /**
     * What the agent's stack answers as it starts the command as a process.
     */
    private function runProcess(string $command): HookResponse
    {
        $call = new HookCall(
            'PreToolUse',
            ['tool_input' => ['command' => $command]],
            ToolType::Journal,
            toolName: new Some('mcp__journal__processes_start'),
        );

        return $this->dispatch(new ListenHookCommand($this->agent->actorId(), $call));
    }
}
