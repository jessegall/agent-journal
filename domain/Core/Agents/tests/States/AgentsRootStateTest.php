<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Drivers\Codex;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Drivers\Data\HoldingProcessData;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\JournalPrompt;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Records\Dto\Audience;
use App\Engine\Records\Events\RecordShared;
use App\Engine\Records\Events\RecordTransferred;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordAgentSession\RecordAgentSessionCommand;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunResource;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Commands\RecordFailedStop\RecordFailedStopCommand;
use App\Engine\Shell\Commands\RequestProcessReview\RequestProcessReviewCommand;
use App\Engine\Shell\Commands\StopIdleProcess\StopIdleProcessCommand;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Data\StopIdleProcessData;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\ProcessEndKey;
use App\Engine\Shell\Resources\ProcessResource;
use App\Engine\States\ActorState;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Contracts\KnownFrameReader;
use App\Engine\States\Enums\HookType;
use App\Engine\States\Models\ActorFrame;
use ArrayObject;
use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Commands\AwaitProcess\AwaitProcessCommand;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\RecordUsedChoice\RecordUsedChoiceCommand;
use Domain\Core\Agents\Commands\SwitchAgentAccount\SwitchAgentAccountCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\SwitchAgentAccountData;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Data\UsedChoiceData;
use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Core\Agents\Events\AgentNoticeHeld;
use Domain\Core\Agents\Events\HealthAlertNoticed;
use Domain\Core\Agents\Events\RestartStillHeld;
use Domain\Core\Agents\Events\SlowQueriesSummed;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\States\AgentsRootState;
use Domain\Core\Agents\States\HeldNoticesState;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\GuardsAgentMessages;
use Domain\Core\Inboxes\Tests\Support\RefusingGuard;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;
use Tests\Support\Journal\AssertableJournal;
use Tests\Support\MovesCommandsToBackground;
use Tests\Support\RecordedDelegation;
use Tests\Support\RecordedDriver;
use Tests\Support\ReplacesTestTranslations;

#[TestSubject(AgentsRootState::class)]
final class AgentsRootStateTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use GuardsAgentMessages;
    use MovesCommandsToBackground;
    use RecordsNativeChildren;
    use ReplacesTestTranslations;
    use SeedsAssignments;
    use StartsBackgroundProcesses;

    #[TestWith([false])]
    #[TestWith([true])]
    public function test_deleting_a_chat_ends_the_turn_only_when_it_is_the_last_chat_with_a_user(bool $hasAnother): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $chat = $this->inboxWith($user, $agent);

        $this->inboxWith($agent, $this->agentActor());

        if ($hasAnother) {
            $this->inboxWith($user, $agent);
        }

        $actorId = $agent->actorId();
        $stops = $hasAnother ? 0 : 1;
        $launcher = new RecordedDriver([]);

        $this->instance(DriverLauncher::class, $launcher);

        $subject = InboxSubject::of($chat->id);
        $token = DriverRun::hashOf('chat-turn');

        $run = $this->dispatch(new CreateDriverRunCommand(
            $actorId,
            $subject,
            $token,
            Codex\AppServerDriver::class,
            DriverRunType::Turn,
        ));

        $this->journal->always(function () use ($run, $hasAnother): void {
            $this->assertSame($hasAnother, DriverRun::query()->findOrFail($run->id)->is_in_turn);
        })->dispatched([
            new DeleteInboxCommand($chat->id),
            new HealthAlertNoticed([$actorId], 'alert', 'An alert arrived.'),
        ], function (AssertableJournal $journal) use ($stops): void {
            $journal->assertRaised(AgentDeleted::class, times: $stops);
            $journal->assertRaised(DriverRunEnded::class, times: $stops);

            if ($stops > 0) {
                $journal->assertRaised(AgentNoticeHeld::class, times: 0);
            }
        });

        $expected = $hasAnother ? [] : [$actorId];

        $this->assertSame($expected, $launcher->stoppedContainers);
    }

    public function test_deleting_a_chat_keeps_an_agent_that_still_has_a_parent(): void
    {
        Queue::fake([StartWithNotice::class]);

        $user = $this->actor();
        [, $child] = $this->assignedFamily();
        $chat = $this->inboxWith($user, $child);

        $this->openRun($child, InboxSubject::of($chat->id), DriverRunType::Turn);

        $this->journal->dispatched([
            new DeleteInboxCommand($chat->id),
        ], function (AssertableJournal $journal) use ($child): void {
            $journal->assertRaised(AgentDeleted::class, times: 0);
            $journal->assertRaised(DriverRunEnded::class, times: 0);
            $this->assertDatabaseHas('driver_runs', ['actor_id' => $child->actorId, 'is_in_turn' => true]);
        });
    }

    public function test_deleting_the_last_chat_of_a_parent_keeps_its_child(): void
    {
        Queue::fake([StartWithNotice::class]);

        $user = $this->actor();
        [$parent, $child] = $this->assignedFamily();
        $chat = $this->inboxWith($user, $parent, $child);

        $this->journal->dispatched([
            new DeleteInboxCommand($chat->id),
        ], function (AssertableJournal $journal) use ($child): void {
            $journal->assertRaised(AgentDeleted::class, times: 1);
            $this->assertDatabaseHas('agents', ['id' => $child->id, 'parent_id' => null]);
        });
    }

    public function test_a_new_agent_gets_all_its_states_in_two_inserts(): void
    {
        $asked = $this->queriesOn('actor_frames', $this->agentActor(...));
        $inserts = array_filter($asked, static fn (string $query): bool => str_starts_with($query, 'insert'));
        $depths = array_filter($asked, static fn (string $query): bool => str_contains($query, 'min("depth")'));

        $this->assertCount(2, $inserts);
        $this->assertSame([], $depths);
    }

    public function test_an_agent_hears_once_that_a_record_was_shared_with_it(): void
    {
        $sharerId = $this->agentActor()->actorId();
        $receiver = $this->agentActor()->actorId();

        $held = $this->heldFromNowOn();

        event(new RecordShared('share', 'note:01JAAAAAAAAAAAAAAAAAAAAAAA', $sharerId, Audience::ofActor($receiver)));

        $this->assertCount(1, $held);
        $this->assertSame($receiver, $held[0]->actorId);
    }

    public function test_an_agent_hears_of_a_record_that_is_its_own_from_now_on(): void
    {
        $receiverId = $this->agentActor()->actorId();

        $held = $this->heldFromNowOn();

        event(new RecordTransferred('transfer', 'note:01JAAAAAAAAAAAAAAAAAAAAAAA', 'agent', $receiverId));

        $this->assertCount(1, $held);
        $this->assertStringContainsString('yours', $held[0]->text);
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function test_nobody_is_told_of_a_record_shared_with_a_project_or_with_a_user(bool $isProject): void
    {
        $this->agentActor();

        $user = $this->actor()->actorId();
        $audience = $isProject ? Audience::ofProject('01JPROJECTAAAAAAAAAAAAAAAA') : Audience::ofActor($user);

        $held = $this->heldFromNowOn();

        event(new RecordShared('share', 'document:01JAAAAAAAAAAAAAAAAAAAAAAA', 'agent', $audience));

        $this->assertCount(0, $held);
    }

    public function test_an_agent_is_told_of_a_health_alert_and_of_new_slow_queries(): void
    {
        Queue::fake([StartWithNotice::class]);

        $actorId = $this->agentActor()->actorId();

        $held = $this->heldFromNowOn();

        event(new HealthAlertNoticed([$actorId], 'alert:01JAAAAAAAAAAAAAAAAAAAAAAA', 'Memory is high.'));
        event(new SlowQueriesSummed([$actorId], 2));

        $this->assertSame('Memory is high.', $held[0]->text);
        $this->assertSame(trans_choice('agents.prompts.slow_query_summary', 2), $held[1]->text);
    }

    public function test_an_agent_is_told_that_one_it_started_still_waits_to_restart(): void
    {
        Queue::fake([StartWithNotice::class]);

        $parentActorId = $this->agentActor()->actorId();
        $held = $this->heldFromNowOn();
        $process = new HoldingProcessData('process', 'bundle', '12');

        event(new RestartStillHeld($parentActorId, 'child', 'Ada', [$process]));

        $processes = __('agents.prompts.restart_held.process', ['process' => '12', 'name' => 'bundle']);

        $this->assertSame(
            __('agents.prompts.restart_held', ['name' => 'Ada', 'processes' => $processes]),
            $held[0]->text,
        );
    }

    public function test_an_agent_starts_with_its_shell_line_messages_and_published_text_states(): void
    {
        $actorId = $this->agentActor()->actorId();

        foreach (['agents.shell_line', 'agents.messages', 'agents.published_text'] as $type) {
            $this->assertDatabaseHas('actor_frames', [
                'actor_id' => $actorId,
                'type' => $type,
            ]);
        }
    }

    #[TestWith(['claude', StreamJsonDriver::class, DriverRunType::Turn])]
    #[TestWith(['claude', TerminalDriver::class, DriverRunType::Terminal])]
    #[TestWith(['codex', Codex\AppServerDriver::class, DriverRunType::Turn])]
    #[TestWith(['codex', Codex\TerminalDriver::class, DriverRunType::Terminal])]
    public function test_only_a_native_launch_in_a_container_warns_the_agent_to_wait(
        string $provider,
        string $driver,
        DriverRunType $type,
    ): void {
        $agent = $this->agentActor();
        $token = 'native-launch-token';
        $command = new CreateDriverRunCommand($agent->actorId(), 'chat', DriverRun::hashOf($token), $driver, $type);

        $this->dispatch($command);

        [$recording, $tool] = match ($provider) {
            'claude' => ['background child and a message to it', 'Agent'],
            'codex' => ['siblings and nested children', 'collaborationspawn_agent'],
        };

        $launch = RecordedDelegation::named($provider, $recording)->hooks('PreToolUse', $tool)[0];
        $response = $this->withToken($token)->postJson("/hooks/{$provider}", $launch)->assertJsonPath('exitCode', 0);
        $output = $response->json('stdout') ?? '{}';
        $reply = json_decode($output, true, flags: JSON_THROW_ON_ERROR);
        $context = $reply['hookSpecificOutput']['additionalContext'] ?? '';

        $wait = __('agents.prompts.wait_for_native_agent');

        $this->assertSame($type === DriverRunType::Turn, str_contains($context, $wait));
    }

    #[WritesRecords('a stack saved before the split of its root state')]
    public function test_a_stack_saved_before_the_split_answers_its_next_hooks_as_before(): void
    {
        $actorId = $this->agentActor()->actorId();
        $notice = 'message-7-waits';

        ActorFrame::query()->forActor($actorId)->forTypes(['agents.published_text'])->delete();

        ActorFrame::query()->forActor($actorId)->forTypes(['agents.root'])->update(['data' => json_encode([
            'heldNotices' => ['message:7' => $notice],
            'heldInboxIds' => [],
            'isHeldWorkAnnounced' => false,
            'isStopRequested' => false,
            'sentTextDigest' => '',
        ])]);

        ActorFrame::query()->forActor($actorId)->forTypes(['agents.shell_line'])->update(['data' => json_encode([
            'unclassified' => ['zork' => 'zork --fast'],
            'toolUses' => 2,
            'unannounced' => [],
        ])]);

        $folder = base_path('domain/Core/Agents/database/migrations');

        (require "{$folder}/2026_12_24_100000_split_agent_frames.php")->up();
        (require "{$folder}/2027_01_13_130000_keep_what_belongs_to_a_held_notice_with_it.php")->up();

        $converted = ActorFrame::query()->forActor($actorId)->forTypes([
            'agents.published_text',
            'agents.classify_commands',
        ])->count();

        $this->assertSame(2, $converted);

        $expected = JournalPrompt::of(__('agents.prompts.message_waiting'));
        $actual = $this->wakeOf($actorId)->context->getOrElse('');

        $this->assertSame(
            $expected,
            $actual,
        );

        $this->assertStringContainsString($notice, $this->toolRequestOf($actorId)->context->getOrElse(''));
    }

    #[TestWith([TerminalDriver::class, 'opus'])]
    #[TestWith([StreamJsonDriver::class, 'haiku'])]
    public function test_only_an_agent_in_a_terminal_adopts_the_model_its_driver_reports(
        string $driver,
        string $model,
    ): void {
        $this->actor();

        $data = CreateAgentData::new(driver: $driver, model: 'haiku', effort: 'low', name: 'Ada');
        $accountId = $driver::worksInAgentContainer() ? $this->sharedAccountId() : $this->accountId();
        $agent = $this->dispatch(new CreateAgentCommand($accountId, $data));

        $call = new HookCall(
            'UserPromptSubmit',
            [
                'prompt' => 'Hello',
                'journal_model' => 'claude-opus-5-5',
            ],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $this->dispatch(new ListenHookCommand($agent->actorId(), $call));

        $this->assertSame($model, Agent::query()->forActorIds([$agent->actorId()])->sole()->model->key());
    }

    /**
     * @return array<string, array{string, array<string, mixed>}>
     */
    public static function reportsOfEffort(): array
    {
        return [
            'a prompt, by the status line' => ['UserPromptSubmit', ['journal_effort' => 'high']],
            'a tool, by the hook itself' => [
                'PreToolUse',
                [
                    'tool_name' => 'Read',
                    'effort' => ['level' => 'high'],
                    'journal_effort' => 'low',
                ],
            ],
            'a terminal that closes' => ['SessionEnd', ['journal_effort' => 'high']],
        ];
    }

    /**
     * @param  string  $event
     * @param  array<string, mixed>  $payload
     */
    #[DataProvider('reportsOfEffort')]
    public function test_an_agent_in_a_terminal_keeps_the_effort_its_user_chose_there(
        string $event,
        array $payload,
    ): void {
        $agent = $this->terminalAgent();

        $this->callHook($agent, $event, $payload);

        $kept = Agent::query()->forActorIds([$agent->actorId()])->sole();

        $this->assertSame('high', $kept->effort->key());
        $this->assertSame('opus', $kept->model->key());
    }

    public function test_a_choice_made_in_the_journal_waits_while_the_terminal_still_runs_on_the_one_before(): void
    {
        $agent = $this->terminalAgent();
        $inboxId = $this->openInbox('Talk', [$agent])->id;

        $choice = UsedChoiceData::ofAgent($agent);

        $this->dispatch(new RecordUsedChoiceCommand($agent->id, $choice, $inboxId));
        $this->dispatch(new UpdateAgentCommand($agent->id, UpdateAgentData::new(effort: 'high')));

        $this->callHook($agent, 'UserPromptSubmit', ['journal_effort' => 'low']);

        $this->assertSame('high', $this->effortOf($agent));

        $this->callHook($agent, 'UserPromptSubmit', ['journal_effort' => 'medium']);

        $this->assertSame('medium', $this->effortOf($agent));
    }

    /**
     * @return array<string, array{array{string, string}, array{string, string}, array{string, string}}>
     */
    public static function choicesThatCross(): array
    {
        return [
            'the model came in, the effort still waits' => [
                ['sonnet', 'high'],
                ['claude-sonnet-5-6', 'low'],
                ['sonnet', 'high'],
            ],
            'the effort came in, the model still waits' => [
                ['sonnet', 'high'],
                ['claude-opus-5-6', 'high'],
                ['sonnet', 'high'],
            ],
            'the model brought an effort nobody chose' => [
                ['sonnet', 'low'],
                ['claude-sonnet-5-6', 'medium'],
                ['sonnet', 'low'],
            ],
            'another model chosen in the terminal, while an effort waits' => [
                ['opus', 'high'],
                ['claude-sonnet-5-6', 'low'],
                ['sonnet', 'high'],
            ],
        ];
    }

    /**
     * @param  array{string, string}  $chosen  the model and the effort chosen in the journal
     * @param  array{string, string}  $reported  what the driver, which ran on Opus and Low, then says it runs on
     * @param  array{string, string}  $kept
     */
    #[DataProvider('choicesThatCross')]
    public function test_a_choice_in_the_journal_stands_when_the_terminal_reports_only_a_part_of_it(
        array $chosen,
        array $reported,
        array $kept,
    ): void {
        $agent = $this->terminalAgent();
        $inboxId = $this->openInbox('Talk', [$agent])->id;

        $choice = UsedChoiceData::ofAgent($agent);

        $this->dispatch(new RecordUsedChoiceCommand($agent->id, $choice, $inboxId));

        [$model, $effort] = $chosen;

        $this->dispatch(new UpdateAgentCommand($agent->id, UpdateAgentData::new(model: $model, effort: $effort)));

        [$reportedModel, $reportedEffort] = $reported;

        $this->callHook($agent, 'UserPromptSubmit', [
            'journal_model' => $reportedModel,
            'journal_effort' => $reportedEffort,
        ]);

        $after = Agent::query()->forActorIds([$agent->actorId()])->sole();

        $this->assertSame($kept, [$after->model->key(), $after->effort->key()]);
    }

    public function test_a_choice_made_before_the_first_message_of_a_terminal_stands(): void
    {
        $agent = $this->terminalAgent();

        $this->workInRun($agent, $this->openInbox('Talk', [$agent])->id);

        $this->dispatch(new UpdateAgentCommand($agent->id, UpdateAgentData::new(compactWindow: 600_000)));

        $start = [
            'source' => 'startup',
            'model' => 'claude-opus-5-6',
        ];

        $this->asActor($agent, fn () => $this->callHook($agent, 'SessionStart', $start));

        $started = Agent::query()->forActorIds([$agent->actorId()])->sole();

        $this->assertTrue($started->used_choice->get()->isSameAs(UsedChoiceData::ofAgent($agent)));
        $this->assertSame([600_000, 600_000], $this->windowsOf($agent));

        $data = UpdateAgentData::new(model: 'sonnet', effort: 'high');

        $this->dispatch(new UpdateAgentCommand($agent->id, $data));

        $this->callHook($agent, 'UserPromptSubmit', [
            'journal_model' => 'claude-opus-5-6',
            'journal_effort' => 'low',
        ]);

        $kept = Agent::query()->forActorIds([$agent->actorId()])->sole();

        $this->assertSame(['sonnet', 'high'], [$kept->model->key(), $kept->effort->key()]);
    }

    public function test_a_window_chosen_in_the_terminal_is_kept_with_the_agent_and_one_of_another_model_is_not(): void
    {
        $agent = $this->terminalAgent();
        $inboxId = $this->openInbox('Talk', [$agent])->id;

        $this->dispatch(new RecordUsedChoiceCommand($agent->id, UsedChoiceData::ofAgent($agent), $inboxId));

        $this->callHook($agent, 'UserPromptSubmit', [
            'journal_model' => 'claude-opus-5-6',
            'journal_compact_window' => 600_000,
        ]);

        $this->assertSame([600_000, 600_000], $this->windowsOf($agent));

        $this->callHook($agent, 'UserPromptSubmit', [
            'journal_model' => 'claude-sonnet-5-6',
            'journal_compact_window' => 0,
        ]);

        $this->assertSame([600_000, 0], $this->windowsOf($agent));

        $this->callHook($agent, 'UserPromptSubmit', ['journal_compact_window' => 250_000]);

        $this->assertSame([250_000, 250_000], $this->windowsOf($agent));

        $this->callHook($agent, 'UserPromptSubmit', ['journal_compact_window' => 0]);

        $this->assertSame([0, 0], $this->windowsOf($agent));
    }

    public function test_a_window_chosen_in_the_journal_waits_for_the_first_report_of_the_terminal(): void
    {
        $agent = $this->terminalAgent();

        $this->dispatch(new UpdateAgentCommand($agent->id, UpdateAgentData::new(compactWindow: 800_000)));

        $this->callHook($agent, 'UserPromptSubmit', ['journal_compact_window' => 0]);

        $this->assertSame([800_000, 0], $this->windowsOf($agent));
    }

    public function test_a_terminal_that_reports_the_size_of_its_parent_keeps_none_of_its_own(): void
    {
        $parent = $this->terminalAgent();
        $child = $this->terminalAgent();
        $inbox = $this->openInbox('Work', [$parent, $child]);
        $digest = hash('sha256', $child->id);
        $data = AssignmentReceiptData::new(InboxSubject::of('7'), $digest, $digest);
        $command = new AssignAgentCommand($parent->id, $child->id, $inbox->id, 'Read the routes.', $data);

        $this->asActor($parent, fn () => $this->dispatch($command));
        $this->dispatch(new UpdateAgentCommand($parent->id, UpdateAgentData::new(compactWindow: 600_000)));
        $this->callHook($child, 'UserPromptSubmit', ['journal_compact_window' => 600_000]);

        $this->assertSame([0, 600_000], $this->windowsOf($child));

        $this->callHook($child, 'UserPromptSubmit', ['journal_compact_window' => 500_000]);

        $this->assertSame([500_000, 500_000], $this->windowsOf($child));
    }

    public function test_an_effort_the_provider_does_not_know_changes_nothing(): void
    {
        $agent = $this->terminalAgent();

        $this->callHook($agent, 'UserPromptSubmit', ['journal_effort' => 'as hard as it can']);

        $this->assertSame('low', $this->effortOf($agent));
    }

    public function test_the_git_branch_an_agent_works_on_is_saved_when_its_driver_reports_it(): void
    {
        $actor = $this->agentActor();

        foreach (['version-6', 'version-6', 'local/lamps'] as $branch) {
            $call = new HookCall(
                'PostToolUse',
                [
                    'tool_name' => 'Bash',
                    'journal_branch' => $branch,
                ],
                ToolType::Other,
                shellCall: None::create(),
                toolSummary: None::create(),
            );

            $this->dispatch(new ListenHookCommand($actor->actorId(), $call));

            $this->assertTrue(Agent::query()->forActorIds([$actor->actorId()])->sole()->isOnBranch($branch));
        }
    }

    public function test_an_agent_whose_copy_fell_behind_reads_it_once_for_each_state(): void
    {
        $this->replaceTranslations('agents', [
            'prompts.copy_behind' => 'copy-lag base=:base count=:count',
            'prompts.copy_behind_files' => 'files=:files',
        ]);

        $actor = $this->agentActor();

        $contexts = [];

        foreach ([
            ['a1', 2, ['lamp.php']],
            ['a1', 2, ['lamp.php']],
            ['b2', 3, []],
            ['b2', 0, []],
        ] as [$commit, $commits, $files]) {
            $lag = [
                'base' => 'main',
                'commit' => $commit,
                'commits' => $commits,
                'files' => $files,
            ];

            $call = new HookCall(
                'UserPromptSubmit',
                ['journal_lag' => $lag],
                ToolType::Other,
                shellCall: None::create(),
                toolSummary: None::create(),
            );

            $reply = $this->dispatch(new ListenHookCommand($actor->actorId(), $call));

            $contexts[] = $reply->context->getOrElse('');
        }

        $this->assertStringContainsString('copy-lag base=main count=2 files=lamp.php', $contexts[0]);
        $this->assertStringNotContainsString('copy-lag', $contexts[1]);
        $this->assertStringContainsString('copy-lag base=main count=3', $contexts[2]);
        $this->assertStringNotContainsString('copy-lag', $contexts[3]);
    }

    public function test_an_agent_is_told_when_a_process_it_started_ends_or_is_stopped(): void
    {
        Queue::fake([DeliverNotice::class]);

        $this->actor();

        $launcher = $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $launcher->shouldReceive('refusalFor')->andReturn(None::create());
        $launcher->shouldReceive('outputOf')->andReturn(None::create());
        $launcher->shouldReceive('usedSecondsOf')->andReturn(None::create());
        $launcher->shouldReceive('start')->andReturnTrue();
        $launcher->shouldReceive('stop')->andReturnTrue();

        $agent = $this->agentActor();

        $this->toolRequestOf($agent->actorId());

        $start = fn (string $name) => $this->asActor($agent, function () use ($agent, $name) {
            $this->workInRun($agent, '01JBBBBBBBBBBBBBBBBBBBBBBB');

            return $this->dispatch(
                new CreateBackgroundProcessCommand(CreateBackgroundProcessData::new($name, 'npm test')),
            );
        });

        $tests = $start('the tests');
        $server = $start('the server');
        $build = $start('the build');

        $this->dispatch(new FinishProcessCommand($tests->id, FinishProcessData::new(exitCode: 3)));
        $this->dispatch(new FinishProcessCommand($build->id, FinishProcessData::new(exitCode: 137)));

        $stopper = $this->newActor();

        $this->asActor($stopper, fn () => $this->dispatch(new StopProcessCommand($server->id)));

        $ended = __('agents.prompts.process_ended', [
            'name' => 'the tests',
            'code' => 3,
            'process' => $tests->number->get(),
        ]);

        Queue::assertPushed(DeliverNotice::class, static fn (
            DeliverNotice $job,
        ): bool => $job->actorId === $agent->actorId()
            && $job->inboxId === '01JBBBBBBBBBBBBBBBBBBBBBBB'
            && $job->notice === $ended);

        $killed = __('agents.prompts.process_killed', [
            'name' => 'the build',
            'process' => $build->number->get(),
        ]);

        Queue::assertPushed(DeliverNotice::class, static fn (DeliverNotice $job): bool => $job->notice === $killed);

        $stopped = __('agents.prompts.process_stopped.by', [
            'name' => 'the server',
            'process' => $server->number->get(),
            'stopper' => $this->domain(ActorNameReader::class)->nameOf($stopper->actorId()),
        ]);

        Queue::assertPushed(DeliverNotice::class, static fn (DeliverNotice $job): bool => $job->notice === $stopped);
    }

    public function test_a_process_stopped_with_the_turn_starts_no_new_turn_and_is_named_at_the_next_one(): void
    {
        Queue::fake([DeliverNotice::class]);

        $this->actor();

        $agent = $this->agentActor();

        $this->toolRequestOf($agent->actorId());

        $processId = $this->backgroundProcessOf($agent, '01JBBBBBBBBBBBBBBBBBBBBBBB', 'the tests', 'npm test');

        $this->asActor(
            $this->newActor(),
            fn () => $this->dispatch(new StopProcessCommand($processId, StopReason::AgentStopped)),
        );

        $held = array_find(
            $this->app->make(KnownFrameReader::class)->statesOf($agent),
            static fn (ActorState $state): bool => $state instanceof HeldNoticesState,
        );

        Queue::assertNotPushed(DeliverNotice::class);

        $this->assertInstanceOf(HeldNoticesState::class, $held);
        $this->assertSame([ProcessEndKey::of($processId)], array_keys($held->heldNotices));
    }

    public function test_an_agent_is_told_why_the_journal_stopped_a_process_that_did_nothing(): void
    {
        Queue::fake([DeliverNotice::class]);

        $launcher = $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $launcher->shouldReceive('refusalFor')->andReturn(None::create());
        $launcher->shouldReceive('outputOf')->andReturn(None::create());
        $launcher->shouldReceive('start')->andReturnTrue();
        $launcher->shouldReceive('stop')->andReturnTrue();

        $agent = $this->agentActor();

        $this->toolRequestOf($agent->actorId());

        $process = $this->asActor($agent, function () use ($agent) {
            $this->workInRun($agent, '01JBBBBBBBBBBBBBBBBBBBBBBB');

            $data = CreateBackgroundProcessData::new('tests', 'npm test');

            return $this->dispatch(new CreateBackgroundProcessCommand($data));
        });

        $this->dispatch(new StopIdleProcessCommand($process->id, StopIdleProcessData::new(3)));

        $notices = Queue::pushed(DeliverNotice::class)
            ->map(static fn (DeliverNotice $job): string => $job->notice)
            ->all();

        $this->assertSame([__('agents.prompts.process_idle', [
            'name' => 'tests',
            'process' => $process->number->get(),
            'minutes' => 3,
        ])], $notices);
    }

    public function test_an_agent_is_asked_about_a_command_that_runs_for_long_and_told_of_a_failed_stop(): void
    {
        Queue::fake([DeliverNotice::class]);

        $agent = $this->agentActor();

        $this->toolRequestOf($agent->actorId());

        $run = $this->workInRun($agent, '01JBBBBBBBBBBBBBBBBBBBBBBB');
        $moved = $this->moveCommandToBackground($run->id, 'make all');

        $values = [
            'name' => 'make all',
            'process' => $moved->number->get(),
        ];

        $this->dispatch(new RequestProcessReviewCommand($moved->id));
        $this->dispatch(new RecordFailedStopCommand($moved->id));

        $notices = Queue::pushed(DeliverNotice::class)
            ->map(static fn (DeliverNotice $job): string => $job->notice)
            ->all();

        $this->assertSame([
            __('agents.prompts.process_check', [
                ...$values,
                'minutes' => 0,
                'output' => __('agents.prompts.process_check.unknown'),
                'processor' => __('agents.prompts.process_check.unknown'),
            ])."\n".__('agents.prompts.process_check.choices', ['minutes' => 60]),
            __('agents.prompts.process_stop_failed', $values),
        ], $notices);
    }

    public function test_the_end_of_a_command_the_driver_moved_is_left_to_the_driver_while_its_run_works(): void
    {
        Queue::fake([DeliverNotice::class]);

        $agent = $this->agentActor();

        $this->toolRequestOf($agent->actorId());

        $run = $this->workInRun($agent, '01JBBBBBBBBBBBBBBBBBBBBBBB');
        $moved = $this->moveCommandToBackground($run->id, 'make all');
        $silent = $this->moveCommandToBackground($run->id, 'make most', 'second-call');

        $this->dispatch(new FinishProcessCommand($moved->id, FinishProcessData::new(exitCode: 0)));

        Queue::assertNotPushed(DeliverNotice::class);

        $launcher = $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $launcher->shouldReceive('refusalFor')->andReturn(new Some('gone'));

        // The driver does not report why the journal stops one.
        $this->dispatch(new StopProcessCommand($silent->id, StopReason::Unanswered));

        Queue::assertPushed(DeliverNotice::class, 1);
    }

    public function test_an_agent_gets_no_news_of_a_process_it_stopped_itself_also_when_it_waits_for_it(): void
    {
        Queue::fake([DeliverNotice::class]);

        $this->actor();

        $agent = $this->agentActor();

        $this->toolRequestOf($agent->actorId());

        $processId = $this->backgroundProcessOf($agent, '01JBBBBBBBBBBBBBBBBBBBBBBB', 'the tests', 'npm test');

        $this->asActor($agent, function () use ($processId): void {
            $this->dispatch(new AwaitProcessCommand($processId, Some::create('01JBBBBBBBBBBBBBBBBBBBBBBB')));
            $this->dispatch(new StopProcessCommand($processId));
        });

        Queue::assertNotPushed(DeliverNotice::class);
    }

    public function test_the_end_of_a_process_is_told_to_the_agent_that_started_it_also_to_a_native_child(): void
    {
        Queue::fake([DeliverNotice::class]);

        $launcher = $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $launcher->shouldReceive('refusalFor')->andReturn(None::create());
        $launcher->shouldReceive('outputOf')->andReturn(None::create());
        $launcher->shouldReceive('start')->andReturnTrue();

        $this->actor();

        $host = $this->host();
        $hostRunId = $this->runOf($host->actorId, 'claude');
        $child = $this->startedChildOf($host, $hostRunId);

        $runs = [
            'own' => DriverRun::query()->findOrFail($hostRunId)->asResource(),
            'of the child' => $this->observedRunOf($child, $hostRunId),
        ];

        foreach ($runs as $name => $run) {
            $process = $this->asActor($run->actorId, function () use ($name, $run): ProcessResource {
                $this->app->make(CurrentRun::class)->enter($run);

                $data = CreateBackgroundProcessData::new($name, 'npm test');

                return $this->dispatch(new CreateBackgroundProcessCommand($data));
            });

            $this->dispatch(new FinishProcessCommand($process->id, FinishProcessData::new(exitCode: 0)));
        }

        $notices = [];

        foreach (Queue::pushed(DeliverNotice::class) as $job) {
            $notices[$job->actorId] = str_contains($job->notice, '"own"') ? 'own' : 'of the child';
        }

        $this->assertSame([
            $host->actorId => 'own',
            $child->actorId => 'of the child',
        ], $notices);
    }

    public function test_an_answer_with_the_reply_command_to_a_message_already_replied_to_is_noticed_at_the_next_tool(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $agent = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Talk', [$this->actor(), $agent]);
        $question = $inboxes->send($inbox->id, 'Ready?');

        $origin = $this->workInRun($agent, $inbox->id)->origin();

        $this->asActor($agent, fn () => $inboxes->send($inbox->id, 'Yes', new Some($question->id)));

        $words = "![reply:inbox={$inbox->id},message={$question->id}] Yes";

        $this->asActor($agent, fn () => $inboxes->send($inbox->id, $words, new Some($question->id), new Some($origin)));

        $notice = __('agents.prompts.reply_dropped', ['message' => $question->id]);

        $this->assertStringContainsString($notice, $this->toolRequestOf($agent->actorId())->context->getOrElse(''));
    }

    public function test_a_refused_message_nobody_answered_is_noticed_at_the_next_tool(): void
    {
        $agent = $this->agentActor();
        $inbox = $this->openInbox('Talk', [$this->actor(), $agent]);

        $this->guardMessagesWith(new RefusingGuard([$inbox->id]));

        $inboxes = $this->domain(InboxesApi::class);

        try {
            $this->asActor($agent, fn () => $inboxes->send($inbox->id, 'Done.'));
        } catch (DomainRefusal) {
            // Nobody reads this refusal, as when the journal writes the agent's words.
        }

        $notice = __('agents.prompts.message_refused', [
            'inbox' => $inbox->id,
            'reason' => RefusingGuard::REASON,
        ]);

        $this->assertStringContainsString($notice, $this->toolRequestOf($agent->actorId())->context->getOrElse(''));
    }

    public function test_an_agent_back_from_another_program_is_told_what_came_meanwhile_and_held_until_it_reads_it(): void
    {
        Queue::fake([ReplyToMessage::class]);

        [$agent, $user, $inboxId] = $this->agentThatRanOnClaude();
        $inboxes = $this->domain(InboxesApi::class);

        $this->switchTo($agent, $this->codexAccount('Codex'), 'gpt-6-luna');
        $asked = $this->asActor($user, static fn () => $inboxes->send($inboxId, 'Remember the fig.'));
        // As the program it ran on did: it read the message and answered.
        $this->asActor($agent->actorId, static fn () => $inboxes->read([$inboxId], [$asked->id => $asked->version]));
        $this->asActor($agent->actorId, static fn () => $inboxes->send($inboxId, 'I will.'));
        $this->turnOn($agent, Codex\AppServerDriver::class, $this->codexAccount('Other'));
        $this->switchTo($agent, $agent->accountId, 'haiku');

        $run = $this->turnRunOf($agent, StreamJsonDriver::class, $inboxId);
        $resumed = $this->hookIn($run, HookType::SessionResumed);
        $line = trans_choice('agents.prompts.read_overview_back', 2, ['tool' => 'overview_read']);

        $this->assertStringContainsString($line, $resumed->context->getOrElse(''));

        $refusal = __('agents.prompts.read_overview_before_stop', ['tool' => 'overview_read']);

        $this->assertStringContainsString($refusal, $this->hookIn($run, HookType::StopRequested)->reason->getOrElse(''));
        $this->assertStringNotContainsString(
            $refusal,
            $this->hookIn($run, HookType::StopRequested)->reason->getOrElse(''),
        );
    }

    public function test_a_change_of_account_on_the_same_program_tells_nothing_of_messages(): void
    {
        Queue::fake([ReplyToMessage::class]);

        [$agent, $user, $inboxId] = $this->agentThatRanOnClaude();
        $inboxes = $this->domain(InboxesApi::class);

        $this->switchTo($agent, $this->heldAccount(new ClaudeAccountProvider(), 'Second'), 'haiku');
        $this->asActor($user, static fn () => $inboxes->send($inboxId, 'Remember the fig.'));

        $resumed = $this->hookIn($this->turnRunOf($agent, StreamJsonDriver::class, $inboxId), HookType::SessionResumed);

        $this->assertSame('', $resumed->context->getOrElse(''));
    }

    /**
     * An agent that ran a turn on Claude in a chat with a user: the two and the chat's id.
     *
     * @return array{AgentResource, Actor, string}
     */
    private function agentThatRanOnClaude(): array
    {
        $user = $this->actor();
        $data = CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada');
        $agent = $this->dispatch(new CreateAgentCommand($this->accountId(), $data));
        $actor = $this->app->make(ActorResolver::class)->actorOf($agent->actorId);
        $inboxId = $this->openInbox('Talk', [$user, $actor])->id;

        $this->turnOn($agent, StreamJsonDriver::class, $agent->accountId);

        return [$agent, $user, $inboxId];
    }

    /**
     * Records that the agent ran a turn on the driver, which leaves it a session there.
     *
     * @param  AgentResource  $agent
     * @param  class-string<Driver>  $driver
     * @param  string  $accountId
     */
    private function turnOn(AgentResource $agent, string $driver, string $accountId): void
    {
        $run = $this->turnRunOf($agent, $driver, (string) Str::ulid());

        $this->dispatch(new RecordAgentSessionCommand($agent->actorId, $driver, 'kept', $run->id, $accountId));
        $this->travel(1)->seconds();
    }

    /**
     * A run of a turn of the agent in the chat, on the driver.
     *
     * @param  AgentResource  $agent
     * @param  class-string<Driver>  $driver
     * @param  string  $inboxId
     * @return DriverRunResource
     */
    private function turnRunOf(AgentResource $agent, string $driver, string $inboxId): DriverRunResource
    {
        $tokenHash = DriverRun::hashOf((string) Str::ulid());
        $command = new CreateDriverRunCommand($agent->actorId, $inboxId, $tokenHash, $driver, DriverRunType::Turn);

        return $this->dispatch($command);
    }

    /**
     * Has the agent go on with the account from its next turn.
     */
    private function switchTo(AgentResource $agent, string $accountId, string $model): void
    {
        $data = SwitchAgentAccountData::new($model, 'low');

        $this->dispatch(new SwitchAgentAccountCommand($agent->id, $accountId, $data));
    }

    /**
     * The answer to the hook the driver of the run calls.
     */
    private function hookIn(DriverRunResource $run, HookType $hook): HookResponse
    {
        return $this->asActor($run->actorId, function () use ($run, $hook): HookResponse {
            $this->app->make(CurrentRun::class)->enter($run);

            return $this->dispatch(new ListenHookCommand($run->actorId, HookCall::ofHookType($hook)));
        });
    }

    /**
     * An agent the user runs in a terminal of their own, on opus with little effort.
     */
    private function terminalAgent(): AgentResource
    {
        $this->actor();

        $data = CreateAgentData::new(driver: TerminalDriver::class, model: 'opus', effort: 'low', name: 'Ada');

        return $this->dispatch(new CreateAgentCommand($this->accountId(), $data));
    }

    /**
     * Has the driver of the agent call the hook.
     *
     * @param  AgentResource  $agent
     * @param  string  $event
     * @param  array<string, mixed>  $payload
     */
    private function callHook(AgentResource $agent, string $event, array $payload): void
    {
        $call = new HookCall($event, $payload, ToolType::Other, shellCall: None::create(), toolSummary: None::create());

        $this->dispatch(new ListenHookCommand($agent->actorId(), $call));
    }

    /**
     * The window chosen for the agent, and the one its driver last reported.
     *
     * @param  AgentResource  $agent
     * @return array{int, int}
     */
    private function windowsOf(AgentResource $agent): array
    {
        $kept = Agent::query()->forActorIds([$agent->actorId()])->sole();

        return [$kept->compact_window, $kept->used_compact_window->get()];
    }

    /**
     * How hard the agent thinks from its next start on.
     */
    private function effortOf(AgentResource $agent): string
    {
        return Agent::query()->forActorIds([$agent->actorId()])->sole()->effort->key();
    }

    /**
     * The answer to the waiter beside the actor's driver asking whether work waits.
     */
    private function wakeOf(string $actorId): HookResponse
    {
        return $this->dispatch(new ListenHookCommand($actorId, HookCall::ofHookType(HookType::WakeRequested)));
    }

    /**
     * The answer to the actor's driver asking to use the shell.
     */
    private function toolRequestOf(string $actorId): HookResponse
    {
        $call = new HookCall(
            'PreToolUse',
            [],
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        return $this->dispatch(new ListenHookCommand($actorId, $call));
    }

    /**
     * The notices held from now on.
     *
     * @return ArrayObject<int, AgentNoticeHeld>
     */
    private function heldFromNowOn(): ArrayObject
    {
        $held = new ArrayObject();

        Event::listen(AgentNoticeHeld::class, static fn (AgentNoticeHeld $event) => $held->append($event));

        return $held;
    }
}
