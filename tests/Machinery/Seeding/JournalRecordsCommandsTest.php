<?php

declare(strict_types=1);

namespace Tests\Machinery\Seeding;

use App\Bus\CommandCall;
use App\Bus\CommandMiddleware\LogCommand;
use App\Bus\CommandOwner;
use App\Bus\Contracts\CommandEnd;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Models\Records\Layout;
use App\Terminals\Commands\SaveLayout\SaveLayoutCommand;
use App\Terminals\Data\LayoutShape;
use Illuminate\Support\Str;
use PHPUnit\Framework\AssertionFailedError;
use Tests\Commands\Terminals\SaveLayoutTest;
use Tests\Support\Bus\Exceptions\RecordedReplyRefused;
use Tests\Support\Bus\ExpectedCommand;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\Seeding\Enums\FixtureRefusalType;
use Tests\Support\Seeding\Exceptions\FixtureRefused;
use Tests\Support\Seeding\TestJournal;
use Tests\TestCase;

/**
 * Commands the journal records end in the recorder instead of their handlers: a route's command is recorded with the
 * whole frame it passed and writes nothing, a refused request records nothing, an arranged reply comes back, a
 * replayed key reaches the recorder once, and the asserts fail on other arguments, another order or a short trail.
 */
#[TestsMachinery(TestJournal::class)]
final class JournalRecordsCommandsTest extends TestCase
{
    use CommitsHookRows;

    protected const array TABLES = [];

    public function test_a_route_sends_its_command_into_the_recorder_through_every_middleware_and_writes_nothing(): void
    {
        $this->journal->owner()->recordCommands();

        $this->journal->route(
            'POST',
            'layouts.store',
            payload: ['name' => 'Writing', 'shape' => SaveLayoutTest::shape('chat')],
        )
            ->assertRedirect();

        $this->journal->assertDispatched(SaveLayoutCommand::class, ['name' => 'Writing'])
            ->assertPassedEveryMiddleware(SaveLayoutCommand::class);
        $this->assertSame(0, Layout::query()->count());
    }

    public function test_a_request_its_validation_refuses_records_nothing(): void
    {
        $this->journal->owner()->recordCommands();

        $this->journal->route(
            'POST',
            'layouts.store',
            payload: ['name' => '', 'shape' => SaveLayoutTest::shape('chat')],
        )
            ->assertSessionHasErrors('name');

        $this->journal->assertNothingDispatched();
    }

    public function test_an_arranged_reply_comes_back_and_a_replayed_key_reaches_the_recorder_once(): void
    {
        $this->journal->owner()->agent('Ada')->sharedInbox('Owner', 'Ada')->recordCommands();
        $inbox = $this->journal->sharedInboxOf('Owner', 'Ada');
        $this->journal->recorderReply(SendMessageCommand::class, 'message-1');
        $command = new SendMessageCommand($inbox->id, 'Hi');

        $first = $this->journal->run($command, 'key-1');
        $again = $this->journal->run($command, 'key-1');

        $this->assertSame(['message-1', 'message-1'], [$first, $again]);
        $this->journal->assertDispatched(SendMessageCommand::class, ['inboxId' => $inbox->id, 'body' => 'Hi'])
            ->assertMessageSent($inbox, 'Owner', 'Hi', 0);
    }

    public function test_commands_are_kept_in_order_and_other_arguments_or_order_fail(): void
    {
        $this->journal->owner()->recordCommands();
        $shape = LayoutShape::from(SaveLayoutTest::shape('chat'));

        $this->journal->runUnkeyed(new SaveLayoutCommand('First', $shape));
        $this->journal->runUnkeyed(new SaveLayoutCommand('Second', $shape));

        $this->journal->assertDispatchedInOrder([
            ExpectedCommand::of(SaveLayoutCommand::class, ['name' => 'First']),
            ExpectedCommand::of(SaveLayoutCommand::class, ['name' => 'Second']),
        ]);
        $this->assertThrows(
            fn () => $this->journal->assertDispatchedInOrder([
                ExpectedCommand::of(SaveLayoutCommand::class, ['name' => 'Second']),
                ExpectedCommand::of(SaveLayoutCommand::class, ['name' => 'First']),
            ]),
            AssertionFailedError::class,
        );
        $this->assertThrows(
            fn () => $this->journal->assertDispatched(SaveLayoutCommand::class, ['name' => 'First'], times: 1),
            AssertionFailedError::class,
        );
    }

    public function test_the_exact_commands_pass_through_every_middleware_and_another_list_fails(): void
    {
        $this->journal->owner()->recordCommands();
        $this->journal->assertDispatchedExactly([]);

        $this->journal->route(
            'POST',
            'layouts.store',
            payload: ['name' => 'Writing', 'shape' => SaveLayoutTest::shape('chat')],
        );

        $this->journal->assertDispatchedExactly([ExpectedCommand::of(SaveLayoutCommand::class, ['name' => 'Writing'])]);
        $this->assertThrows(fn () => $this->journal->assertDispatchedExactly([]), AssertionFailedError::class);
    }

    public function test_a_command_its_sender_does_not_declare_fails_the_declared_assert(): void
    {
        $this->journal->owner()->recordCommands();
        $this->journal->runUnkeyed(new SaveLayoutCommand('Writing', LayoutShape::from(SaveLayoutTest::shape('chat'))));

        $this->journal->assertDispatchedOnlyDeclared([SaveLayoutCommand::class], 'the test');
        $this->assertThrows(
            fn () => $this->journal->assertDispatchedOnlyDeclared([SendMessageCommand::class], 'the test'),
            AssertionFailedError::class,
        );
    }

    public function test_replies_arranged_together_each_come_back_for_their_class(): void
    {
        $this->journal->owner()->agent('Ada')->sharedInbox('Owner', 'Ada')->recordCommands();
        $inbox = $this->journal->sharedInboxOf('Owner', 'Ada');
        $this->journal->recorderReplies([SendMessageCommand::class => 'message-1']);

        $this->assertSame('message-1', $this->journal->run(new SendMessageCommand($inbox->id, 'Hi')));
    }

    public function test_a_start_that_sent_a_heartbeat_just_now_records_it_on_its_session(): void
    {
        $start = $this->journal->owner()->signedStart('Ada');

        $this->journal->heartbeatOf($start);

        $this->assertNotNull($start->session->refresh()->last_heartbeat_at);
    }

    public function test_a_value_object_argument_matches_an_equal_one_and_fails_a_different_one(): void
    {
        $this->journal->owner()->recordCommands();
        $this->journal->runUnkeyed(new SaveLayoutCommand('Writing', LayoutShape::from(SaveLayoutTest::shape('chat'))));

        $this->journal->assertDispatched(SaveLayoutCommand::class, ['shape' => LayoutShape::from(SaveLayoutTest::shape('chat'))]);
        $this->assertThrows(
            fn () => $this->journal->assertDispatched(
                SaveLayoutCommand::class,
                ['shape' => LayoutShape::from(SaveLayoutTest::shape('tasks'))],
            ),
            AssertionFailedError::class,
        );
    }

    public function test_an_argument_of_another_type_fails_the_assert(): void
    {
        $this->journal->owner()->agent('Ada')->sharedInbox('Owner', 'Ada')->recordCommands();
        $inbox = $this->journal->sharedInboxOf('Owner', 'Ada');
        $this->journal->recorderReply(SendMessageCommand::class, Str::ulid());

        $this->journal->run(new SendMessageCommand($inbox->id, '7'));

        $this->assertThrows(
            fn () => $this->journal->assertDispatched(SendMessageCommand::class, ['body' => 7]),
            AssertionFailedError::class,
        );
    }

    public function test_a_command_with_a_short_trail_fails_the_whole_frame_assert(): void
    {
        $this->journal->owner()->recordCommands();
        $command = new SaveLayoutCommand('Writing', LayoutShape::from(SaveLayoutTest::shape('chat')));
        $call = CommandCall::of($command, CommandOwner::CORE, false, false, null)->passedThrough(LogCommand::class);

        $this->journal->actAs('Owner');
        $this->app->make(CommandEnd::class)->finish($call, fn () => null);

        $this->assertThrows(
            fn () => $this->journal->assertPassedEveryMiddleware(SaveLayoutCommand::class),
            AssertionFailedError::class,
        );
    }

    public function test_a_recorder_verb_before_the_recorder_is_in_place_is_refused(): void
    {
        $this->assertThrows(
            fn () => $this->journal->dispatched(),
            fn (FixtureRefused $refused) => $refused->type === FixtureRefusalType::NoRecorder,
        );
    }

    public function test_a_stringable_reply_to_a_command_that_returns_a_string_comes_back_as_that_string(): void
    {
        $this->journal->owner()->agent('Ada')->sharedInbox('Owner', 'Ada')->recordCommands();
        $inbox = $this->journal->sharedInboxOf('Owner', 'Ada');
        $id = Str::ulid();
        $this->journal->recorderReply(SendMessageCommand::class, $id);

        $this->assertSame((string) $id, $this->journal->run(new SendMessageCommand($inbox->id, 'Hi')));
    }

    public function test_a_reply_its_handler_could_not_give_is_refused(): void
    {
        $this->journal->owner()->agent('Ada')->sharedInbox('Owner', 'Ada')->recordCommands();
        $inbox = $this->journal->sharedInboxOf('Owner', 'Ada');

        $this->assertThrows(fn () => $this->journal->recorderReply(SendMessageCommand::class, 7), RecordedReplyRefused::class);
        $this->assertThrows(
            fn () => $this->journal->recorderReply(SaveLayoutCommand::class, 'saved'),
            RecordedReplyRefused::class,
        );
        $this->assertThrows(
            fn () => $this->journal->run(new SendMessageCommand($inbox->id, 'Hi')),
            RecordedReplyRefused::class,
        );
    }
}
