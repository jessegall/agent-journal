<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Http;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Chat\Contracts\ChatApi;
use Domain\Chat\Dto\ChatNotice;
use Domain\Chat\Exceptions\ChatStartRefused;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\AgentStartFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\InLinkedFolder;
use Domain\Core\Agents\Tests\Support\SeedsOutsiders;
use Domain\Core\Inboxes\Commands\ArchiveInbox\ArchiveInboxCommand;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Projects\Commands\UnlinkProjectFolder\UnlinkProjectFolderCommand;
use Domain\Projects\Data\ShownLinkData;
use Domain\Projects\Models\Project;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Commands\EndFirstStart\EndFirstStartCommand;
use Domain\Terminals\Commands\RecordTerminalMachine\RecordTerminalMachineCommand;
use Domain\Terminals\Commands\RetryFirstStart\RetryFirstStartCommand;
use Domain\Terminals\Events\TerminalStartHeldBack;
use Domain\Terminals\Http\Extensions\TerminalChatNotice;
use Domain\Terminals\Jobs\EndOverdueFirstStarts;
use Domain\Terminals\Jobs\EndQuietTerminalRun;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\MachinePresence;
use Domain\Terminals\Support\TerminalSecret;
use Domain\Terminals\Support\TerminalUpdateOffer;
use Domain\Terminals\Tests\Concerns\SignsTerminals;
use Domain\Terminals\Tests\Concerns\TakesStarts;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

/**
 * The first start of a chat that never had a program, taken by a program of its machine.
 */
#[TestSubject('domain/Terminals/database/migrations/2028_01_09_100000_keep_that_a_chat_waits_for_its_first_program.php')]
final class FirstStartTest extends EngineTestCase
{
    use SeedsOutsiders;
    use SignsTerminals;
    use TakesStarts;

    public function test_a_chat_that_never_ran_is_offered_without_a_run_and_started_once(): void
    {
        [$key, $chat] = $this->waitingChat();

        $chat = $this->newChatInFolder($chat);

        $headers = $this->machineHeader();

        $this->withToken($key)->postJson('/terminal/starts', [], $headers)
            ->assertOk()
            ->assertJsonPath('starts.1.previousRun', '-');

        $taking = [
            'previousRun' => '-',
            'version' => $chat->fresh()->version,
            'token_digest' => DriverRun::hashOf('the-takers-own-token'),
        ];

        $address = '/terminal/starts/'.strtolower($chat->id);

        $this->withToken($key)->postJson($address, $taking, $headers)
            ->assertOk()
            ->assertJsonPath('previousRun', '');

        $started = TerminalChat::query()->findOrFail($chat->id);

        $this->assertFalse($started->awaits_first_start);
        $this->assertTrue($started->runs_without_terminal);
        $this->assertSame($started->driver_run_id, $started->sessionRunId());
        $this->assertContains('running', $this->stepsOf($started));
        $this->withToken($key)->postJson($address, $taking, $headers)->assertConflict();
    }

    public function test_a_lost_first_start_stays_a_first_start_and_three_say_why(): void
    {
        [$key, $known] = $this->waitingChat();
        $chat = $this->newChatInFolder($known);
        $address = '/terminal/starts/'.strtolower($chat->id);

        foreach (range(1, 3) as $take) {
            $taking = [
                'previousRun' => '-',
                'version' => $chat->fresh()->version,
                'token_digest' => DriverRun::hashOf("token {$take}"),
            ];

            $this->withToken($key)->postJson($address, $taking, $this->machineHeader())->assertOk();
            $this->app->call([new EndQuietTerminalRun(), 'handle']);
            $this->travel(TerminalChat::FIRST_SIGN_SECONDS + 1)->seconds();
            $this->app->call([new EndQuietTerminalRun(), 'handle']);

            $this->assertTrue($chat->fresh()->awaits_first_start);

            if ($take === 1) {
                $this->assertSame('running', $this->stepsOf($chat)['machine']);
            }
        }

        $reason = __('terminals.chat_notice.start_unanswered');

        $this->assertTrue($chat->fresh()->start_wanted_since->isEmpty());
        $this->assertSame(
            __('terminals.chat_notice.first_start_failed', ['reason' => $reason]),
            $this->noticeOf($chat)->get()->text,
        );
    }

    public function test_an_older_cli_is_offered_no_new_chat_and_the_chat_gives_the_command_that_renews_it(): void
    {
        [$key, $known] = $this->waitingChat();

        $chat = $this->newChatInFolder($known);

        $this->app->make(MachinePresence::class)->note($chat->machine_mark->get());
        $this->recordEvents();

        $this->assertTrue($this->noticeOf($chat)->isEmpty());

        foreach ([1, 2] as $ask) {
            $this->askAsAnOlderCli($key)
                ->assertOk()
                ->assertJsonCount(1, 'starts')
                ->assertJsonPath('starts.0.previousRun', strtolower($known->driver_run_id));
        }

        $this->assertRaisedTimes(TerminalStartHeldBack::class, 1);

        $notice = $this->noticeOf($chat)->get();

        $this->assertSame(__('terminals.chat_notice.ask_with_command_required'), $notice->text);
        $this->assertStringContainsString($chat->inbox_id, $notice->command->get());

        $this->withToken($key)->postJson('/terminal/starts', [], $this->machineHeader())
            ->assertOk()
            ->assertJsonPath('starts.1.previousRun', '-');

        $this->assertTrue($this->noticeOf($chat)->isEmpty());
    }

    public function test_an_older_cli_that_updates_by_itself_has_the_chat_say_it_starts_after_the_update(): void
    {
        [$key, $known] = $this->waitingChat();

        $chat = $this->newChatInFolder($known);

        $this->terminalWithOlderFiles($key, $known, 'always');
        $this->askAsAnOlderCli($key)->assertOk();

        $notice = $this->noticeOf($chat)->get();

        $this->assertSame(__('terminals.chat_notice.cli_updating'), $notice->text);
        $this->assertTrue($notice->isBusy);
        $this->assertTrue($notice->command->isEmpty());
    }

    public function test_an_older_cli_that_waits_for_its_user_has_the_chat_offer_the_update(): void
    {
        [$key, $known] = $this->waitingChat();

        $chat = $this->newChatInFolder($known);

        $this->terminalWithOlderFiles($key, $known, 'ask', ['Journal-Tells-Update-Question' => 'yes', 'Journal-Shows-Updates' => 'yes']);
        $this->askAsAnOlderCli($key)->assertOk();

        $notice = $this->noticeOf($chat)->get();

        $this->assertSame(__('terminals.chat_notice.required_files'), $notice->text);
        $this->assertSame(__('terminals.chat_notice.update'), $notice->action->get()->label);

        $terminal = TerminalChat::query()->latest('id')->firstOrFail();

        $this->assertSame(__('terminals.chat_notice.newer_files'), $this->noticeOf($terminal)->get()->text);
    }

    public function test_an_older_cli_with_automatic_updates_off_has_the_chat_say_so_and_give_the_command(): void
    {
        [$key, $known] = $this->waitingChat();

        $chat = $this->newChatInFolder($known);

        $this->dispatch(new UpdateSettingCommand(TerminalUpdateOffer::SETTING, false));
        $this->askAsAnOlderCli($key)->assertOk();

        $notice = $this->noticeOf($chat)->get();

        $this->assertSame(__('terminals.chat_notice.cli_updates_off'), $notice->text);
        $this->assertStringContainsString($chat->inbox_id, $notice->command->get());
    }

    public function test_the_key_of_a_folder_acts_as_the_user_who_linked_it(): void
    {
        $owner = $this->actor();
        $linker = $this->actor();

        $key = $this->linkedFolderKey($owner, '/Users/someone/journal');

        $this->withToken($key)->postJson('/terminal/sessions', [
            'command' => 'codex',
            'name' => 'Grace',
            'model' => 'gpt-6-luna',
            'effort' => 'low',
            'token_digest' => DriverRun::hashOf('a-terminal-token'),
            'start' => 'a1b2c3',
        ])->assertOk();

        $this->assertSame($linker->actorId(), TerminalChat::query()->sole()->owner_id);
    }

    public function test_another_machine_is_not_offered_the_chat(): void
    {
        [$key, $chat] = $this->waitingChat();

        $chat = $this->newChatInFolder($chat);

        $this->assertNotSame(TerminalSecret::digestOf(str_repeat('a', 32)), $chat->machine_mark->get());

        $this->withToken($key)->postJson('/terminal/starts', [], $this->machineHeader(str_repeat('a', 32)))
            ->assertOk()
            ->assertJsonPath('starts', []);
    }

    public function test_a_machine_the_user_never_ran_a_chat_of_the_project_on_is_refused(): void
    {
        [, $chat] = $this->waitingChat();

        $this->expectException(DomainRefusal::class);

        $this->startInFolder($chat, TerminalSecret::digestOf(str_repeat('a', 32)));
    }

    public function test_sending_a_first_message_to_a_known_folder_twice_gives_one_waiting_chat(): void
    {
        [, $known] = $this->waitingChat();

        $message = $this->messageTo($known);

        $this->post('/chats', $message)->assertRedirect();
        $this->post('/chats', $message)->assertRedirect();

        $started = TerminalChat::query()->whereKeyNot($known->id)->sole();

        $this->assertTrue($started->awaits_first_start);
        $this->assertSame($known->machine_mark->get(), $started->machine_mark->get());
    }

    public function test_a_folder_of_another_user_is_refused(): void
    {
        [, $known] = $this->waitingChat();

        $this->actor();

        $this->expectException(ChatStartRefused::class);

        $this->post('/chats', $this->messageTo($known));
    }

    #[WritesRecords('flags of its own are reported by a terminal, which no test runs')]
    public function test_the_chat_shows_that_it_waits_for_the_machine_and_why_a_start_was_refused(): void
    {
        [$key, $known] = $this->waitingChat();

        $chat = $this->newChatInFolder($known);

        $this->assertSame(['machine' => 'running', 'driver' => 'waiting', 'prompt' => 'waiting'], $this->stepsOf($chat));

        TerminalChat::query()->whereKey($chat->id)->update(['has_own_flags' => true]);

        $taking = [
            'previousRun' => '-',
            'version' => $chat->fresh()->version,
            'token_digest' => DriverRun::hashOf('the-takers-own-token'),
        ];

        $this->withToken($key)
            ->postJson('/terminal/starts/'.strtolower($chat->id), $taking, $this->machineHeader())
            ->assertConflict();

        $this->assertSame(['machine' => 'done', 'driver' => 'failed', 'prompt' => 'waiting'], $this->stepsOf($chat));
    }

    #[WritesRecords('what a terminal and a machine copy report of themselves, which no test runs')]
    public function test_it_skips_permission_questions_only_as_the_last_terminal_of_the_folder_did(): void
    {
        [, $known] = $this->waitingChat();

        $this->newChatInFolder($known);

        $this->assertFolderSkips([]);

        $skipping = ['skips_permissions' => true];

        TerminalChat::query()->whereKey($known->id)->update($skipping);

        $this->assertFolderSkips(['codex']);

        $this->startInFolder($known, $known->machine_mark->get());

        $this->assertTrue(TerminalChat::query()->latest('id')->firstOrFail()->skips_permissions);

        $last = TerminalChat::query()->whereKeyNot($known->id);

        $last->update(['has_terminal_window' => true, 'has_own_flags' => true]);

        $this->assertFolderSkips([]);

        $last->update(['has_terminal_window' => false]);

        foreach (['is_in_copy' => true, 'has_own_flags' => true, 'has_terminal_window' => false] as $column => $value) {
            TerminalChat::query()->whereKey($known->id)->update([...$skipping, $column => $value]);

            $this->assertFolderSkips([]);

            TerminalChat::query()->whereKey($known->id)->update([$column => ! $value]);
        }

        TerminalChat::query()->whereKey($known->id)->update(['linked_folder' => '/Users/someone/before']);

        $this->assertFolderSkips([]);
    }

    public function test_the_new_chat_page_offers_the_folders_of_the_viewer_alone(): void
    {
        [, $known] = $this->waitingChat();

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('folderOptions', 1)
            ->where('folderOptions.0.id', $known->id)
            ->where('folderOptions.0.project', $known->project_id));

        $this->actor();

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page->has('folderOptions', 0));
    }

    #[WritesRecords('a folder linked under another name of the machine, which no test makes')]
    public function test_a_start_is_given_only_to_the_folder_that_was_picked(): void
    {
        [$key, $known] = $this->waitingChat();

        $chat = $this->newChatInFolder($known);

        TerminalChat::query()->whereKey($chat->id)->update(['linked_folder' => '/Users/someone/elsewhere']);

        $this->withToken($key)->postJson('/terminal/starts', [], $this->machineHeader())
            ->assertOk()
            ->assertJsonCount(1, 'starts');
    }

    public function test_a_wait_ends_after_a_day_and_its_user_can_start_it_again(): void
    {
        [$key, $known] = $this->waitingChat();

        $chat = $this->newChatInFolder($known);

        $this->travel(25)->hours();

        app()->call([new EndOverdueFirstStarts(), 'handle']);

        $this->assertSame(['machine' => 'failed', 'driver' => 'waiting', 'prompt' => 'waiting'], $this->stepsOf($chat));
        $this->assertFalse($chat->fresh()->canStartAgain());

        $this->dispatch(new RetryFirstStartCommand($chat->id));

        $this->assertSame(['machine' => 'running', 'driver' => 'waiting', 'prompt' => 'waiting'], $this->stepsOf($chat));
        $this->assertTrue($chat->fresh()->canStartAgain());
    }

    public function test_a_message_after_the_program_ended_has_the_chat_start_again(): void
    {
        [$key, $known] = $this->waitingChat();

        $chat = $this->newChatInFolder($known);

        $this->withToken($key)->postJson('/terminal/starts/'.strtolower($chat->id), [
            'previousRun' => '-',
            'version' => $chat->fresh()->version,
            'token_digest' => DriverRun::hashOf('the-takers-own-token'),
        ], $this->machineHeader())->assertOk();

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));
        $this->dispatch(new CreateMessageCommand($chat->inbox_id, CreateMessageData::new('Go on')));

        $this->assertTrue($chat->fresh()->start_wanted_since->isDefined());
    }

    public function test_a_message_after_stop_has_the_chat_wait_again(): void
    {
        [, $known] = $this->waitingChat();

        $chat = $this->newChatInFolder($known);

        $this->dispatch(new EndFirstStartCommand($chat->id));

        $this->assertFalse($chat->fresh()->canStartAgain());

        $owner = $this->current()->actor();

        $this->current()->actAs($this->outsider());
        $this->dispatch(new CreateMessageCommand($chat->inbox_id, CreateMessageData::new('Go on')));

        $this->assertFalse($chat->fresh()->canStartAgain());

        $this->current()->actAs($owner);
        $this->dispatch(new CreateMessageCommand($chat->inbox_id, CreateMessageData::new('Go on')));

        $this->assertTrue($chat->fresh()->canStartAgain());
    }

    public function test_a_wait_ends_when_its_chat_is_deleted(): void
    {
        [, $known] = $this->waitingChat();

        $chat = $this->newChatInFolder($known);

        $this->dispatch(new DeleteInboxCommand($chat->inbox_id));
        $this->dispatch(new EndFirstStartCommand($chat->id, new Some('Chat deleted')));

        foreach (TerminalChat::query()->whereKey($chat->id)->option() as $left) {
            $this->assertTrue($left->start_wanted_since->isEmpty());
        }
    }

    public function test_a_wait_ends_when_its_chat_is_archived_or_its_folder_unlinked_or_it_is_stopped(): void
    {
        [$key, $known] = $this->waitingChat();

        $archived = $this->newChatInFolder($known);

        $this->dispatch(new ArchiveInboxCommand($archived->inbox_id));

        $this->assertFalse($archived->fresh()->canStartAgain());

        $this->dispatch(new EndFirstStartCommand($archived->id));

        $this->assertTrue($archived->fresh()->start_failure->isDefined());

        $this->dispatch(new RetryFirstStartCommand($archived->id));
        $shown = ShownLinkData::ofProject(Project::query()->findOrFail($known->project_id));

        $this->dispatch(new UnlinkProjectFolderCommand($known->project_id, $shown));

        $this->assertFalse($archived->fresh()->canStartAgain());
        $this->assertSame(['machine' => 'failed', 'driver' => 'waiting', 'prompt' => 'waiting'], $this->stepsOf($archived));
    }

    /**
     * Asks which starts wait as the Journal CLI of an earlier version does, which names no start level.
     */
    private function askAsAnOlderCli(string $key): TestResponse
    {
        $this->flushHeaders();

        return $this->withToken($key)->postJson('/terminal/starts', [], ['Journal-Machine-Mark' => self::MARK]);
    }

    /**
     * Another terminal of the machine, connected, that signs with older files.
     *
     * @param  string  $key
     * @param  TerminalChat  $known
     * @param  string  $answer
     * @param  array<string, string>  $headers
     */
    private function terminalWithOlderFiles(string $key, TerminalChat $known, string $answer, array $headers = []): void
    {
        $this->withToken($key)->postJson('/terminal/sessions', [
            'command' => 'codex',
            'name' => 'Ada',
            'model' => 'gpt-6-luna',
            'effort' => 'low',
            'token_digest' => DriverRun::hashOf('an-open-terminal-token'),
            'start' => 'd4e5f6',
        ])->assertOk();

        $terminal = TerminalChat::query()->latest('id')->firstOrFail();

        $this->dispatch(new RecordTerminalMachineCommand($terminal->id, $known->machine_mark->get()));
        $this->signWith('an-open-terminal-token', self::olderFiles($answer, $headers));
    }

    /**
     * What the chat says of its terminal.
     *
     * @param  TerminalChat  $chat
     * @return Option<ChatNotice>
     */
    private function noticeOf(TerminalChat $chat): Option
    {
        return $this->app->make(TerminalChatNotice::class)->noticeOf($chat->inbox_id, $chat->agent_actor_id);
    }

    /**
     * The new chat page says which programs ask no permission in the folder.
     *
     * @param  list<string>  $programs
     */
    private function assertFolderSkips(array $programs): void
    {
        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('folderOptions.0.skipsPermissionsWith', $programs));
    }

    /**
     * How far each step of the chat's start is.
     *
     * @return array<string, string>
     */
    private function stepsOf(TerminalChat $chat): array
    {
        $starts = app(AgentsApi::class)->findAgentStarts(AgentStartFilters::inInbox($chat->inbox_id));
        $steps = [];

        foreach ($starts->first()->steps as $progress) {
            $steps[$progress->step->value] = $progress->status->value;
        }

        return $steps;
    }

    /**
     * The form of a new chat that works in the folder of the chat.
     *
     * @return array<string, string>
     */
    private function messageTo(TerminalChat $known): array
    {
        $agent = app(AgentsApi::class)->findFirst(AgentFilters::forActors($known->agent_actor_id))->get();

        return [
            'body' => 'Add a CSV export',
            'account' => $agent->accountId,
            'model' => $agent->model->key(),
            'effort' => $agent->effort->key(),
            'project' => $known->project_id,
            'linkedFolder' => $known->id,
            'requestKey' => 'one-send',
        ];
    }

    /**
     * A new chat in the folder of the chat, on its machine.
     */
    private function newChatInFolder(TerminalChat $known): TerminalChat
    {
        $this->startInFolder($known, $known->machine_mark->get());

        return TerminalChat::query()->whereKeyNot($known->id)->sole();
    }

    private function startInFolder(TerminalChat $known, string $machine): void
    {
        $agent = app(AgentsApi::class)->findFirst(AgentFilters::forActors($known->agent_actor_id))->get();

        app(CurrentActor::class)->actingAs($known->owner_id, fn (): mixed => app(ChatApi::class)->createChat(
            $agent->accountId,
            'Ada',
            $agent->model->key(),
            $agent->effort->key(),
            place: new Some(new InLinkedFolder($known->project_id, $machine, $known->linked_folder->get())),
        ));
    }
}
