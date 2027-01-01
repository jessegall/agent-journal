<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\RunSightingLog;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Terminals\Commands\NoteOwnFlags\NoteOwnFlagsCommand;
use Domain\Terminals\Http\Controllers\TakeWaitingStartController;
use Domain\Terminals\Http\Extensions\TerminalChatNotice;
use Domain\Terminals\Jobs\EndQuietTerminalRun;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\TakesStarts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TakeWaitingStartController::class)]
final class TakeWaitingStartControllerTest extends EngineTestCase
{
    use TakesStarts;

    public function test_the_first_program_takes_the_start_and_the_second_is_refused(): void
    {
        [$key, $chat] = $this->waitingChat();
        $path = '/terminal/starts/'.strtolower($chat->id);
        $taking = $this->takingOf($chat);

        $this->withToken($key)->postJson($path, $taking, $this->machineHeader())
            ->assertOk()
            ->assertJsonPath('token', '')
            ->assertJsonPath('skipFlag', null)
            ->assertJsonPath('previousRun', $taking['previousRun']);

        $this->withToken($key)->postJson($path, $taking, $this->machineHeader())->assertConflict();

        $this->assertTrue($chat->fresh()->runs_without_terminal);
    }

    public function test_a_start_whose_answer_got_lost_is_offered_again_after_a_minute(): void
    {
        [$key, $chat] = $this->waitingChat();
        $path = '/terminal/starts/'.strtolower($chat->id);
        $taking = $this->takingOf($chat);

        $this->dispatch(new CreateMessageCommand($chat->inbox_id, CreateMessageData::new('Go on')));
        $this->withToken($key)->postJson($path, $taking, $this->machineHeader())->assertOk();

        $this->passMinuteWithoutSign();

        $lost = $chat->fresh();

        $this->assertFalse($lost->is_connected);
        $this->assertTrue($lost->start_wanted_since->isDefined());
        $this->assertTrue($lost->start_failure->isEmpty());
        $this->assertGreaterThan($taking['version'], $lost->version);
        $this->assertSame($taking['previousRun'], strtolower($lost->sessionRunId()));
        $this->assertSame(1, Inbox::query()->findOrFail($chat->inbox_id)->messages()->count());

        // The late program of the lost run is refused.
        $this->withToken('the-takers-own-token')->postJson('/terminal/sessions/sign')->assertUnauthorized();

        $this->withToken($key)->postJson('/terminal/starts', [], $this->machineHeader())
            ->assertOk()
            ->assertJsonPath('starts.0.previousRun', $taking['previousRun'])
            ->assertJsonPath('starts.0.version', $lost->version);
    }

    public function test_a_program_that_gave_its_first_sign_keeps_the_ten_minutes_of_a_quiet_one(): void
    {
        [$key, $chat] = $this->waitingChat();
        $path = '/terminal/starts/'.strtolower($chat->id);

        $this->withToken($key)->postJson($path, $this->takingOf($chat), $this->machineHeader())->assertOk();
        $this->withToken('the-takers-own-token')->postJson('/terminal/sessions/sign')->assertNoContent();

        $this->passMinutesWithJournal(TerminalChat::RETURN_MINUTES);

        $this->assertTrue($chat->fresh()->is_connected);

        $this->passMinutesWithJournal(TerminalChat::QUIET_MINUTES + 1);

        $this->assertFalse($chat->fresh()->is_connected);
        $this->assertTrue($chat->fresh()->start_failure->isEmpty());
    }

    public function test_a_quiet_run_ended_while_a_message_waits_has_its_start_wanted_again(): void
    {
        [$key, $chat] = $this->waitingChat();
        $path = '/terminal/starts/'.strtolower($chat->id);

        $this->dispatch(new CreateMessageCommand($chat->inbox_id, CreateMessageData::new('Go on')));
        $this->withToken($key)->postJson($path, $this->takingOf($chat), $this->machineHeader())->assertOk();
        $this->withToken('the-takers-own-token')->postJson('/terminal/sessions/sign')->assertNoContent();

        $this->passMinutesWithJournal(TerminalChat::QUIET_MINUTES + TerminalChat::RETURN_MINUTES + 1);

        $this->assertFalse($chat->fresh()->is_connected);
        $this->assertTrue($chat->fresh()->start_wanted_since->isDefined());
    }

    public function test_a_call_of_the_run_other_than_a_sign_counts_as_its_first_sign(): void
    {
        [$key, $chat] = $this->waitingChat();
        $path = '/terminal/starts/'.strtolower($chat->id);

        $this->withToken($key)->postJson($path, $this->takingOf($chat), $this->machineHeader())->assertOk();
        $this->app->make(RunSightingLog::class)->note($chat->fresh()->driver_run_id);

        $this->passMinuteWithoutSign();

        $this->assertTrue($chat->fresh()->is_connected);
        $this->assertTrue($chat->fresh()->start_wanted_since->isEmpty());
    }

    public function test_the_third_lost_start_in_a_row_says_so_in_the_chat_with_the_way_to_try_again(): void
    {
        [$key, $chat] = $this->waitingChat();
        $path = '/terminal/starts/'.strtolower($chat->id);

        foreach (range(1, 3) as $take) {
            $this->withToken($key)->postJson($path, [
                ...$this->takingOf($chat->fresh()),
                'previousRun' => strtolower($chat->fresh()->sessionRunId()),
                // Every program makes its own token.
                'token_digest' => DriverRun::hashOf("token {$take}"),
            ], $this->machineHeader())->assertOk();

            $this->passMinuteWithoutSign();
        }

        $failed = $chat->fresh();
        $reason = __('terminals.chat_notice.start_unanswered');

        $this->assertSame($reason, $failed->start_failure->get());
        $this->assertTrue($failed->start_wanted_since->isEmpty());

        $notice = $this->app->make(TerminalChatNotice::class)->noticeOf($chat->inbox_id, $chat->agent_actor_id)->get();

        $this->assertSame(__('terminals.chat_notice.start_failed', ['reason' => $reason]), $notice->text);
        $this->withToken($key)->postJson('/terminal/starts', [], $this->machineHeader())->assertJsonCount(0, 'starts');
    }

    public function test_a_chat_started_with_flags_of_its_own_is_left_for_its_terminal(): void
    {
        [$key, $chat] = $this->waitingChat();
        $path = '/terminal/starts/'.strtolower($chat->id);

        $this->dispatch(new NoteOwnFlagsCommand($chat->id));

        $this->withToken($key)->postJson($path, $this->takingOf($chat->fresh()), $this->machineHeader())
            ->assertConflict();

        $this->assertFalse($chat->fresh()->runs_without_terminal);
        $this->assertTrue($chat->fresh()->start_failure->isDefined());
    }

    public function test_a_start_of_an_older_run_or_version_is_refused(): void
    {
        [$key, $chat] = $this->waitingChat();
        $path = '/terminal/starts/'.strtolower($chat->id);

        $older = [
            ...$this->takingOf($chat),
            'version' => $chat->version + 1,
        ];

        $this->withToken($key)->postJson($path, $older, $this->machineHeader())->assertConflict();

        $this->assertFalse($chat->fresh()->runs_without_terminal);
    }

    public function test_another_user_and_another_machine_are_refused(): void
    {
        [$key, $chat] = $this->waitingChat();
        $path = '/terminal/starts/'.strtolower($chat->id);
        $taking = $this->takingOf($chat);
        $elsewhere = $this->machineHeader('fedcba9876543210fedcba9876543210');

        $this->withToken($key)->postJson($path, $taking, $elsewhere)->assertConflict();

        $other = $this->linkedFolderKey($this->newActor(), '/Users/other/journal');

        $this->withToken($other)->postJson($path, $taking, $this->machineHeader())->assertConflict();

        $this->assertFalse($chat->fresh()->runs_without_terminal);
    }

    /**
     * Lets the time a taken start has pass, and has the journal look.
     */
    private function passMinuteWithoutSign(): void
    {
        $this->app->call([new EndQuietTerminalRun(), 'handle']);
        $this->travel(TerminalChat::FIRST_SIGN_SECONDS + 1)->seconds();
        $this->app->call([new EndQuietTerminalRun(), 'handle']);
    }

    /**
     * Advances the clock as a journal that continues to look each minute.
     */
    private function passMinutesWithJournal(int $minutes): void
    {
        for ($minute = 0; $minute < $minutes; $minute++) {
            $this->travel(1)->minute();
            $this->app->call([new EndQuietTerminalRun(), 'handle']);
        }
    }
}
