<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\States;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Models\ActorFrame;
use App\Mcp\Attributes\AlwaysAvailable;
use App\Mcp\Contracts\ToolIndex;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Shipping\ShippedProfiles;
use Domain\Profiles\States\ProfileRootState;
use Domain\Profiles\Tests\Support\DrivesProfiledAgent;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Override;
use Tests\Support\Attributes\StateTest;
use Tests\Support\EngineTestCase;

#[StateTest(ProfileRootState::class)]
final class ProfileRootStateTest extends EngineTestCase
{
    use DrivesProfiledAgent;
    use RecordsNativeChildren;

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

        $this->assertSame([HookDecision::Neutral, HookDecision::Neutral], [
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

    public function test_reading_files_and_opening_web_pages_are_allowed_apart(): void
    {
        $this->limitTo(['tools' => ['read']]);

        $page = $this->request('WebFetch', ToolType::Web);

        $this->assertSame(HookDecision::Deny, $page->decision);
        $this->assertStringContainsString(ToolType::Web->label(), $page->reason->get());
        $this->assertSame(HookDecision::Neutral, $this->request('Read', ToolType::Read)->decision);

        $this->agent = $this->agentActor();

        $this->limitTo(['tools' => ['read', 'web']]);

        $this->assertSame(HookDecision::Neutral, $this->request('WebFetch', ToolType::Web)->decision);
    }

    public function test_a_researcher_opens_web_pages(): void
    {
        $researcher = $this->app->make(ShippedProfiles::class)->all()['researcher'];
        $profile = $this->dispatch(new CreateProfileCommand($researcher));

        $this->dispatch(new AddProfileAgentCommand($profile->id, $this->agent->actorId()));

        foreach (['WebFetch', 'WebSearch', 'web_search'] as $toolName) {
            $this->assertSame(HookDecision::Neutral, $this->request($toolName, ToolType::Web)->decision);
        }
    }

    public function test_only_the_named_journal_tools_and_those_for_talking_are_allowed(): void
    {
        $this->limitTo(['journalTools' => ['scripts_update']]);

        $decisions = array_map(
            fn (string $name): HookDecision => $this->request("mcp__journal__{$name}", ToolType::Journal)->decision,
            ['scripts_update', 'messages_create', 'tasks_create'],
        );

        $this->assertSame([HookDecision::Neutral, HookDecision::Neutral, HookDecision::Deny], $decisions);
    }

    public function test_starting_a_process_counts_as_the_shell(): void
    {
        $this->limitTo([
            'tools' => ['read'],
            'journalTools' => ['processes_start'],
        ]);

        $this->assertSame(
            HookDecision::Deny,
            $this->request('mcp__journal__processes_start', ToolType::Journal)->decision,
        );
    }

    public function test_every_kept_tool_remains_available_under_a_restrictive_profile(): void
    {
        $access = new ProfileAccessData(tools: [ToolType::Read], journalTools: ['tasks_overview']);
        $tools = $this->app->make(ToolIndex::class)->namesWith(AlwaysAvailable::class);

        $this->assertCount(9, $tools);
        $this->assertTrue($access->refusalOfJournalTool('tasks_create')->isDefined());

        foreach ($tools as $name) {
            $this->assertTrue($access->refusalOfJournalTool($name)->isEmpty(), $name);
        }
    }

    public function test_a_journal_tool_that_writes_or_runs_outside_the_journal_counts_as_that(): void
    {
        $this->limitTo(['tools' => ['read']]);

        $decisions = array_map(
            fn (ToolType $type): HookDecision => $this->request('mcp__journal__folder_write', $type)->decision,
            [ToolType::Read, ToolType::Write, ToolType::Shell],
        );

        $this->assertSame([HookDecision::Neutral, HookDecision::Deny, HookDecision::Deny], $decisions);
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

        $this->dispatch(
            new UpdateProfileCommand(
                $profileId,
                UpdateProfileData::new(access: ProfileAccessData::from(['tools' => ['read', 'shell']])),
            ),
        );

        $after = $this->request('Bash', ToolType::Shell);

        $this->assertSame([HookDecision::Deny, HookDecision::Neutral], [$before->decision, $after->decision]);
    }

    public function test_a_tool_a_profile_stops_allowing_while_the_call_waits_for_its_turn_is_refused(): void
    {
        $profileId = $this->limitTo(['tools' => ['read', 'shell']]);

        $run = $this->dispatch(
            new CreateDriverRunCommand(
                $this->agent->actorId(),
                'chat',
                DriverRun::hashOf('a-token'),
                StreamJsonDriver::class,
            ),
        );

        $narrower = UpdateProfileData::new(access: ProfileAccessData::from(['tools' => ['read']]));
        $isWaiting = true;

        // The lock is taken once everything read before it is read, so the change comes right after that.
        DB::listen(function (QueryExecuted $query) use (&$isWaiting, $profileId, $narrower): void {
            if ($isWaiting && str_contains($query->sql, 'pg_advisory_xact_lock')) {
                $isWaiting = false;

                $this->dispatch(new UpdateProfileCommand($profileId, $narrower));
            }
        });

        $call = new HookCall('PreToolUse', [], ToolType::Shell, toolName: new Some('Bash'));
        $response = $this->dispatch(new ReceiveHookCallCommand($run->id, $call));

        $this->assertFalse($isWaiting);
        $this->assertSame(HookDecision::Deny, $response->decision);
    }

    public function test_a_profile_with_both_subagent_switches_off_refuses_a_dispatch_and_a_native_start(): void
    {
        $this->limitTo([]);

        $dispatch = $this->request('mcp__journal__agents_dispatch', ToolType::Journal);
        $native = $this->request('Agent', ToolType::Subagent);

        $this->assertSame([HookDecision::Deny, HookDecision::Deny], [$dispatch->decision, $native->decision]);
        $this->assertSame(__('profiles.prompts.dispatch_off'), $native->reason->get());
    }

    public function test_turning_the_subagent_switches_on_counts_from_the_next_tool(): void
    {
        $profileId = $this->limitTo([]);
        $journalData = UpdateProfileData::new(access: ProfileAccessData::from(['canDispatchSubagents' => true]));

        $this->dispatch(new UpdateProfileCommand($profileId, $journalData));

        $dispatch = $this->request('mcp__journal__agents_dispatch', ToolType::Journal);
        $nativeRefused = $this->request('Agent', ToolType::Subagent);

        $bothData = UpdateProfileData::new(access: ProfileAccessData::from([
            'canDispatchSubagents' => true,
            'canDispatchNativeSubagents' => true,
        ]));

        $this->dispatch(new UpdateProfileCommand($profileId, $bothData));

        $native = $this->request('Agent', ToolType::Subagent);

        $this->assertSame(HookDecision::Neutral, $dispatch->decision);
        $this->assertSame(__('profiles.prompts.native_dispatch_off'), $nativeRefused->reason->get());
        $this->assertSame(HookDecision::Allow, $native->decision);
    }

    public function test_native_subagents_without_journal_subagents_are_refused(): void
    {
        $profileId = $this->limitTo([]);
        $nativeOnly = ['access' => ['canDispatchNativeSubagents' => true]];

        $this->assertThrows(
            fn () => $this->dispatch(
                new UpdateProfileCommand($profileId, UpdateProfileData::validateAndCreate($nativeOnly)),
            ),
            ValidationException::class,
        );
    }

    public function test_a_change_starts_the_validation_once(): void
    {
        $this->putOnProfile(['requirements' => [self::TESTS]]);

        $this->changeFile();
        $this->recordChange();

        $frames = ActorFrame::query()
            ->forActor($this->agent->actorId())
            ->forTypes(['profiles.validate_changes'])
            ->get();

        $this->assertCount(1, $frames);
    }

    public function test_a_subagent_of_its_driver_may_use_no_more_than_the_agent_that_started_it(): void
    {
        $host = $this->host();

        $this->agent = $this->app->make(ActorResolver::class)->actorOf($host->actorId);

        $this->limitTo(['tools' => ['read']]);

        $child = $this->startedChildOf($host, $this->runOf($host->actorId, 'claude'));

        $this->agent = $this->app->make(ActorResolver::class)->actorOf($child->actorId);

        $this->assertSame(HookDecision::Deny, $this->request('Bash', ToolType::Shell)->decision);
        $this->assertSame(HookDecision::Neutral, $this->request('Read', ToolType::Read)->decision);
    }
}
