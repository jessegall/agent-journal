<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Events\FileChangesRecorded;
use App\Engine\Shell\Events\ShellSegmentStopped;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;
use App\Engine\States\Commands\ListenEvent\ListenEventCommand;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Resources\ProfileResource;
use Illuminate\Support\Str;
use PhpOption\None;

/**
 * An agent on a profile, driven through its stack: its profile, the files it changes, the commands it runs, and what its
 * stack answers when it asks for a tool or wants to stop.
 */
trait DrivesProfiledAgent
{
    use SeedsProfiles;

    /**
     * The tests.
     */
    private const array TESTS = [
        'name' => 'Tests',
        'command' => 'composer test:affected',
    ];

    /**
     * The style.
     */
    private const array STYLE = [
        'name' => 'Style',
        'command' => 'vendor/bin/pint --test',
    ];

    private Actor $agent;

    /**
     * Puts the agent on a new profile with the access, and gives the profile's id.
     *
     * @param  array<string, list<string>>  $access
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

        $this->dispatch(new AddProfileAgentCommand($profile->id, $this->agent->getKey()));

        return $profile;
    }

    /**
     * The agent's edit tool changes a file.
     */
    private function changeFile(): void
    {
        $call = new HookCall('PostToolUse', 'Edit', None::create(), [], ToolType::Write, None::create(), ['src/Task.php']);

        $this->dispatch(new ListenHookCommand($this->agent->getKey(), $call));
    }

    /**
     * The scan of the agent's folder records a changed file, by whatever tool.
     */
    private function recordChange(): void
    {
        $event = new FileChangesRecorded('run', $this->agent->getKey(), 'inbox:chat');

        $this->dispatch(new ListenEventCommand($this->agent->getKey(), $event));
    }

    /**
     * The actor runs the command, which ends with the code.
     */
    private function runCommand(string $command, int $exitCode, Actor|null $actor = null): void
    {
        $segment = WrappedSegmentData::from(['id' => (string) Str::ulid(), 'text' => $command]);
        $runner = $actor ?? $this->agent;

        $this->app->make(ShellSegmentCache::class)->register($runner->getKey(), (string) Str::ulid(), [$segment]);

        $this->dispatch(new ListenEventCommand($this->agent->getKey(), new ShellSegmentStopped($segment->id, $exitCode)));
    }

    /**
     * What the agent's stack answers as it wants to stop.
     */
    private function stop(): HookResponse
    {
        $call = new HookCall('Stop', '', None::create(), [], ToolType::Other, None::create());

        return $this->dispatch(new ListenHookCommand($this->agent->getKey(), $call));
    }

    /**
     * What the agent's stack answers as its program asks to use the tool.
     *
     * @param  string  $toolName
     * @param  ToolType  $type
     * @param  list<string>  $files
     * @return HookResponse
     */
    private function request(string $toolName, ToolType $type, array $files = []): HookResponse
    {
        $call = new HookCall('PreToolUse', $toolName, None::create(), [], $type, None::create(), $files);

        return $this->dispatch(new ListenHookCommand($this->agent->getKey(), $call));
    }
}
