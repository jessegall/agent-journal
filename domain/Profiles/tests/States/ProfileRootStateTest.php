<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\States;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\States\Models\ActorFrame;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Shipping\ShippedProfiles;
use Domain\Profiles\States\ProfileRootState;
use Domain\Profiles\Tests\Support\DrivesProfiledAgent;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Validation\ValidationException;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProfileRootState::class)]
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
        $data = $this->app->make(ShippedProfiles::class)->all()['researcher'];
        $profile = $this->dispatch(new CreateProfileCommand($data));

        $this->dispatch(new AddProfileAgentCommand($profile->id, $this->agent->actorId()));

        foreach (['WebFetch', 'WebSearch', 'web_search', 'webrun'] as $toolName) {
            $this->assertSame(HookDecision::Neutral, $this->request($toolName, ToolType::Web)->decision);
        }
    }

    public function test_an_agent_that_only_reads_changes_no_file_and_does_everything_else(): void
    {
        $this->limitTo(['onlyReads' => true]);

        $decisions = [
            'edit' => $this->request('Edit', ToolType::Write, ['src/Task.php'])->decision,
            'change' => $this->runLine('rm src/Task.php')->decision,
            'look' => $this->runLine('git log --oneline')->decision,
            'temporary' => $this->runLine('git show HEAD:a > "$TMPDIR/a"')->decision,
            'task' => $this->request('mcp__journal__tasks_create', ToolType::Journal)->decision,
            'page' => $this->request('WebFetch', ToolType::Web)->decision,
        ];

        $this->assertSame([
            'edit' => HookDecision::Deny,
            'change' => HookDecision::Deny,
            'look' => HookDecision::Neutral,
            'temporary' => HookDecision::Neutral,
            'task' => HookDecision::Neutral,
            'page' => HookDecision::Neutral,
        ], $decisions);
    }

    #[TestWith([false, 'refusedInContainer'])]
    #[TestWith([true, 'refusedOnMachine'])]
    public function test_a_reader_runs_what_the_table_says(bool $isOnMachine, string $column): void
    {
        if ($isOnMachine) {
            $this->agent = $this->app->make(ActorResolver::class)->actorOf($this->terminalAgent()->actorId);
        }

        $this->limitTo(['onlyReads' => true]);

        $table = $this->app->make(Filesystem::class)->json(base_path('tests/Fixtures/ToolCards/reader-requests.json'));
        $expected = array_column($table, $column, 'command');
        $refused = [];

        // Only the profile's refusal counts: a line with an unknown command also leaves the agent to classify it.
        $refusal = __('profiles.prompts.only_reads');

        foreach (array_keys($expected) as $command) {
            $refused[$command] = str_contains($this->runLine($command)->reason->getOrElse('-'), $refusal);
        }

        $this->assertSame($expected, $refused);
    }

    public function test_a_process_of_a_reader_is_judged_as_on_a_machine_wherever_it_runs(): void
    {
        $this->limitTo(['onlyReads' => true]);

        $line = 'curl -d a=1 http://localhost:8000/book';

        $this->assertSame([HookDecision::Neutral, HookDecision::Deny], [
            $this->runLine($line)->decision,
            $this->runProcess($line)->decision,
        ]);
    }

    #[TestWith(['npm install', 'npm --version', 'npm test'])]
    #[TestWith(['go mod tidy', 'go version', 'go test ./...'])]
    #[TestWith(['python -m pip install requests', 'python --version', 'python -m pytest'])]
    public function test_a_reader_changes_nothing_by_a_line_or_a_process(
        string $change,
        string $look,
        string $test,
    ): void {
        $this->limitTo(['onlyReads' => true]);

        $refusal = __('profiles.prompts.only_reads');

        $this->assertStringContainsString($refusal, $this->runLine($change)->reason->get());
        $this->assertStringContainsString($refusal, $this->runProcess($change)->reason->get());
        $this->assertSame(HookDecision::Neutral, $this->runLine($look)->decision);
        $this->assertSame(HookDecision::Neutral, $this->runProcess($look)->decision);
        $this->assertSame(HookDecision::Neutral, $this->runProcess($test)->decision);
    }

    #[TestWith(['git add . >/dev/null'])]
    #[TestWith(['git -C . commit -m done 2>&1'])]
    #[TestWith(['git add . && git commit -m "a: b"'])]
    public function test_an_agent_that_only_commits_runs_its_commits(string $line): void
    {
        $this->limitTo(['onlyCommits' => true]);

        $this->assertSame(HookDecision::Neutral, $this->runLine($line)->decision);
    }

    #[TestWith(['rm -rf src'])]
    #[TestWith(['./git add .'])]
    #[TestWith(['git -C $folder add .'])]
    #[TestWith(['git add . > src/app.php'])]
    #[TestWith(['A=rm; $A -rf src; git add .'])]
    #[TestWith(['git --exec-path=/tmp/x add .'])]
    #[TestWith(['git add $((1 + $(rm -rf src)))'])]
    #[TestWith(['git() { rm -rf src; }; git add .'])]
    #[TestWith(["GIT_EDITOR='rm -rf src' git commit"])]
    #[TestWith(['git --config-env=core.editor=X commit'])]
    #[TestWith(["env GIT_EDITOR='rm -rf src' git commit"])]
    #[TestWith(["git -c core.fsmonitor='rm -rf src' add ."])]
    #[TestWith(['git add .; case x in x) rm -rf src;; esac'])]
    public function test_an_agent_that_only_commits_runs_nothing_else(string $line): void
    {
        $this->limitTo(['onlyCommits' => true]);

        $refusal = __('profiles.prompts.only_commits');

        $this->assertStringContainsString($refusal, $this->runLine($line)->reason->getOrElse(''));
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

    public function test_turning_the_child_switches_on_counts_from_the_next_tool(): void
    {
        $profileId = $this->limitTo([]);
        $journalData = UpdateProfileData::new(access: ProfileAccessData::from(['canStartAgents' => true]));

        $this->dispatch(new UpdateProfileCommand($profileId, $journalData));

        $dispatch = $this->request('mcp__journal__agents_dispatch', ToolType::Journal);
        $nativeRefused = $this->request('Agent', ToolType::Agent);

        $bothData = UpdateProfileData::new(access: ProfileAccessData::from([
            'canStartAgents' => true,
            'canStartNativeAgents' => true,
        ]));

        $this->dispatch(new UpdateProfileCommand($profileId, $bothData));

        $native = $this->request('Agent', ToolType::Agent);

        $this->assertSame(HookDecision::Neutral, $dispatch->decision);
        $this->assertSame(__('profiles.prompts.native_dispatch_off'), $nativeRefused->reason->get());
        $this->assertSame(HookDecision::Allow, $native->decision);
    }

    public function test_native_agents_without_journal_children_are_refused(): void
    {
        $profileId = $this->limitTo([]);
        $nativeOnly = ['access' => ['canStartNativeAgents' => true]];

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

    public function test_a_change_starts_no_validation_for_a_profile_without_checks_or_no_profile(): void
    {
        $this->changeFile();
        $this->recordChange();

        $this->putOnProfile(['requirements' => []]);

        $this->changeFile();
        $this->recordChange();

        $this->assertDatabaseMissing('actor_frames', ['type' => 'profiles.validate_changes']);
    }

    public function test_a_child_of_its_driver_may_use_no_more_than_the_agent_that_started_it(): void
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
