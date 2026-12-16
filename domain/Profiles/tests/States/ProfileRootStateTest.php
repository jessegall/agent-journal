<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Events\FileChangesRecorded;
use App\Engine\Shell\Events\ShellSegmentStopped;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;
use App\Engine\States\Commands\ListenEvent\ListenEventCommand;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\Testing\Attributes\StateTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Notifications\Events\NotificationCreated;
use Domain\Notifications\NotificationsApi;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Profiles\States\ProfileRootState;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Illuminate\Support\Str;
use Override;
use PhpOption\None;

#[StateTest(ProfileRootState::class)]
final class ProfileRootStateTest extends EngineTestCase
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
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();

        $this->agent = $this->agentActor();
    }

    public function test_an_agent_without_a_profile_or_without_limits_uses_everything(): void
    {
        $withoutProfile = $this->request('Edit', ToolType::Write, ['src/Task.php']);

        $this->limitTo([]);

        $withoutLimits = $this->request('Edit', ToolType::Write, ['src/Task.php']);

        $this->assertSame([
            HookDecision::Neutral,
            HookDecision::Neutral,
        ], [
            $withoutProfile->decision,
            $withoutLimits->decision,
        ]);
    }

    public function test_a_tool_outside_the_profile_is_refused_and_the_others_go_on(): void
    {
        $this->limitTo(['tools' => ['read', 'write']]);

        $shell = $this->request('Bash', ToolType::Shell);

        $this->assertSame(HookDecision::Deny, $shell->decision);
        $this->assertStringContainsString(ToolType::Shell->label(), $shell->reason->get());
        $this->assertSame(HookDecision::Neutral, $this->request('Read', ToolType::Read)->decision);
    }

    public function test_only_the_named_journal_tools_and_those_for_talking_are_allowed(): void
    {
        $this->limitTo(['journalTools' => ['scripts_update']]);

        $decisions = array_map(
            fn (string $name): HookDecision => $this->request("mcp__journal__{$name}", ToolType::Journal)->decision,
            [
                'scripts_update',
                'messages_create',
                'tasks_create',
            ],
        );

        $this->assertSame([HookDecision::Neutral, HookDecision::Neutral, HookDecision::Deny], $decisions);
    }

    public function test_starting_a_process_counts_as_the_shell(): void
    {
        $this->limitTo(['tools' => ['read'], 'journalTools' => ['processes_start']]);

        $this->assertSame(HookDecision::Deny, $this->request('mcp__journal__processes_start', ToolType::Journal)->decision);
    }

    public function test_a_file_outside_the_folders_is_refused_by_name(): void
    {
        $this->limitTo(['folders' => ['docs/', './domain/Scripts']]);

        $inside = $this->request('Edit', ToolType::Write, ['docs/notes.md', 'domain/Scripts/src/Script.php']);
        $beside = $this->request('Edit', ToolType::Write, ['docs/notes.md', 'domain/ScriptsOther/Script.php']);

        $this->assertSame(HookDecision::Neutral, $inside->decision);
        $this->assertSame(HookDecision::Deny, $beside->decision);
        $this->assertStringContainsString('domain/ScriptsOther/Script.php', $beside->reason->get());
    }

    public function test_a_changed_profile_counts_from_the_next_tool(): void
    {
        $profileId = $this->limitTo(['tools' => ['read']]);
        $before = $this->request('Bash', ToolType::Shell);

        $this->dispatch(new UpdateProfileCommand($profileId, UpdateProfileData::from(['access' => ['tools' => [
            'read',
            'shell',
        ]]])));

        $after = $this->request('Bash', ToolType::Shell);

        $this->assertSame([HookDecision::Deny, HookDecision::Neutral], [$before->decision, $after->decision]);
    }

    public function test_an_agent_that_changed_nothing_or_has_no_requirements_stops_at_once(): void
    {
        $this->putOnProfile(['requirements' => [self::TESTS]]);

        $withoutChanges = $this->stop();

        $this->putOnProfile([]);

        $this->changeFile();

        $withoutRequirements = $this->stop();

        $this->assertSame([
            HookDecision::Neutral,
            HookDecision::Neutral,
        ], [
            $withoutRequirements->decision,
            $withoutChanges->decision,
        ]);
    }

    public function test_a_stop_after_a_change_is_refused_with_the_requirements_that_have_not_passed(): void
    {
        $this->putOnProfile(['requirements' => [self::TESTS, self::STYLE]]);
        $this->changeFile();
        $this->runCommand(self::TESTS['command'], 0);

        $refused = $this->stop();

        $this->assertSame(HookDecision::Deny, $refused->decision);
        $this->assertStringContainsString(self::STYLE['command'], $refused->reason->get());
        $this->assertStringNotContainsString(self::TESTS['command'], $refused->reason->get());
    }

    public function test_the_agent_stops_once_every_requirement_passed(): void
    {
        $this->putOnProfile(['requirements' => [self::TESTS, self::STYLE]]);
        $this->changeFile();

        $this->runCommand(self::TESTS['command'], 0);
        $this->runCommand(self::STYLE['command'], 0);

        $this->assertSame(HookDecision::Neutral, $this->stop()->decision);
    }

    public function test_a_failed_requirement_and_one_another_actor_ran_do_not_count(): void
    {
        $this->putOnProfile(['requirements' => [self::TESTS]]);
        $this->changeFile();

        $this->runCommand(self::TESTS['command'], 1);
        $this->runCommand(self::TESTS['command'], 0, $this->agentActor());

        $this->assertSame(HookDecision::Deny, $this->stop()->decision);
    }

    public function test_a_change_makes_every_requirement_due_again(): void
    {
        $this->putOnProfile(['requirements' => [self::TESTS]]);
        $this->changeFile();
        $this->runCommand(self::TESTS['command'], 0);
        $this->recordChange();

        $this->assertSame(HookDecision::Deny, $this->stop()->decision);
    }

    public function test_after_three_refused_stops_the_agent_stops_and_the_owner_of_the_profile_is_notified(): void
    {
        $profile = $this->putOnProfile(['requirements' => [self::TESTS]]);

        $this->recordEvents();

        $this->changeFile();

        $decisions = array_map(fn (): HookDecision => $this->stop()->decision, range(1, 5));

        $this->assertSame([
            HookDecision::Deny,
            HookDecision::Deny,
            HookDecision::Deny,
            HookDecision::Neutral,
            HookDecision::Neutral,
        ], $decisions);

        $notificationId = '';

        $this->assertRaised(NotificationCreated::class, function (NotificationCreated $event) use (&$notificationId): bool {
            $notificationId = $event->notificationId;

            return true;
        });

        $notification = $this->domain(NotificationsApi::class)->findOrFail($notificationId);

        $this->assertSame($profile->actorId, $notification->recipient);
        $this->assertStringContainsString($profile->name, $notification->text);
        $this->assertStringContainsString(self::TESTS['name'], $notification->text);
    }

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
