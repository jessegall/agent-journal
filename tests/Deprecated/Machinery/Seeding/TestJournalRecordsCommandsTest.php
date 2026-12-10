<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Seeding;

use App\Deprecated\Accounts\Commands\RenameAccount\RenameAccountCommand;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Bus\CommandCall;
use App\Deprecated\Bus\CommandOwner;
use App\Deprecated\Bus\Contracts\CommandEnd;
use App\Deprecated\Bus\Middleware\LogCommand;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Inboxes\Models\Inbox;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Deprecated\Settings\Commands\SetSetting\SetSettingCommand;
use App\Deprecated\Settings\Data\SettingsChange;
use App\Deprecated\Settings\Dtos\SettingReference;
use App\Deprecated\Settings\Dtos\TextSettingValue;
use App\Deprecated\Settings\Enums\SettingsOutcome;
use App\Deprecated\Settings\Setting\SettingRegistry;
use App\Deprecated\Support\Data\RecordIdentity;
use Illuminate\Support\Str;
use PHPUnit\Framework\AssertionFailedError;
use Tests\Deprecated\Support\Bus\Exceptions\RecordedReplyRefused;
use Tests\Deprecated\Support\Bus\ExpectedCommand;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\Seeding\Enums\FixtureRefusalType;
use Tests\Deprecated\Support\Seeding\Exceptions\FixtureRefused;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\TestCase;

/**
 * Commands the journal records end in the recorder instead of their handlers: a route's command is recorded with the
 * whole frame it passed and writes nothing, a refused request records nothing, an arranged reply comes back, a
 * replayed key reaches the recorder once, and the asserts fail on other arguments, another order or a short trail.
 */
#[TestsMachinery(TestJournal::class)]
final class TestJournalRecordsCommandsTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = [];

    public function test_a_route_sends_its_command_into_the_recorder_through_every_middleware_and_writes_nothing(): void
    {
        $this->journal->owner()->recordCommands();

        $accountId = strtolower((string) Str::ulid());

        $this->journal->patch(
            'accounts.rename',
            ['account' => $accountId],
            payload: ['label' => 'Writing'],
        )
            ->assertRedirect();

        $this->journal->assertDispatched(RenameAccountCommand::class, ['label' => 'Writing'])
            ->assertPassedEveryMiddleware(RenameAccountCommand::class);
    }

    public function test_a_request_its_validation_refuses_records_nothing(): void
    {
        $this->journal->owner()->recordCommands();

        $accountId = strtolower((string) Str::ulid());

        $this->journal->patch(
            'accounts.rename',
            ['account' => $accountId],
            payload: ['label' => ''],
        )
            ->assertSessionHasErrors('label');

        $this->journal->assertNothingDispatched();
    }

    public function test_an_arranged_reply_comes_back_and_a_replayed_key_reaches_the_recorder_once(): void
    {
        $this->journal->owner()->agent('Ada')->sharedInbox('Owner', 'Ada')->recordCommands();
        $inbox = $this->journal->sharedInboxOf('Owner', 'Ada');
        $this->journal->recorderReply(SendMessageCommand::class, 'message-1');
        $command = new SendMessageCommand($inbox->id, 'Hi');

        $first = $this->journal->run($command, 'key-1')->get();
        $again = $this->journal->run($command, 'key-1')->get();

        $this->assertSame(['message-1', 'message-1'], [$first, $again]);
        $this->journal->assertDispatched(SendMessageCommand::class, ['inboxId' => $inbox->id, 'body' => 'Hi'])
            ->assertMessageSent($inbox, 'Owner', 'Hi', 0);
    }

    public function test_commands_are_kept_in_order_and_other_arguments_or_order_fail(): void
    {
        $this->journal->owner()->recordCommands();
        $accountId = strtolower((string) Str::ulid());

        $this->journal->runUnkeyed(new RenameAccountCommand($accountId, 'First'));
        $this->journal->runUnkeyed(new RenameAccountCommand($accountId, 'Second'));

        $this->journal->assertDispatchedInOrder([
            ExpectedCommand::of(RenameAccountCommand::class, ['label' => 'First']),
            ExpectedCommand::of(RenameAccountCommand::class, ['label' => 'Second']),
        ]);
        $this->assertThrows(
            fn () => $this->journal->assertDispatchedInOrder([
                ExpectedCommand::of(RenameAccountCommand::class, ['label' => 'Second']),
                ExpectedCommand::of(RenameAccountCommand::class, ['label' => 'First']),
            ]),
            AssertionFailedError::class,
        );
        $this->assertThrows(
            fn () => $this->journal->assertDispatched(RenameAccountCommand::class, ['label' => 'First'], times: 1),
            AssertionFailedError::class,
        );
    }

    public function test_the_exact_commands_pass_through_every_middleware_and_another_list_fails(): void
    {
        $this->journal->owner()->recordCommands();
        $this->journal->assertDispatchedExactly([]);

        $accountId = strtolower((string) Str::ulid());

        $this->journal->patch(
            'accounts.rename',
            ['account' => $accountId],
            payload: ['label' => 'Writing'],
        );

        $this->journal->assertDispatchedExactly(
            [ExpectedCommand::of(RenameAccountCommand::class, ['label' => 'Writing'])],
        );
        $this->assertThrows(fn () => $this->journal->assertDispatchedExactly([]), AssertionFailedError::class);
    }

    public function test_a_command_its_sender_does_not_declare_fails_the_declared_assert(): void
    {
        $this->journal->owner()->recordCommands();
        $this->journal->runUnkeyed(new RenameAccountCommand(strtolower((string) Str::ulid()), 'Writing'));

        $this->journal->assertDispatchedOnlyDeclared([RenameAccountCommand::class], 'the test');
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

        $this->assertSame('message-1', $this->journal->run(new SendMessageCommand($inbox->id, 'Hi'))->get());
    }

    public function test_a_start_that_sent_a_heartbeat_just_now_records_it_on_its_session(): void
    {
        $start = $this->journal->owner()->signedStart('Ada');

        $this->journal->heartbeatOf($start);

        $this->assertNotNull($start->session->refresh()->last_heartbeat_at);
    }

    public function test_a_value_object_argument_matches_an_equal_one_and_fails_a_different_one(): void
    {
        $this->journal->owner()->recordCommands()->recorderReply(
            SetSettingCommand::class,
            new SettingsChange(SettingRegistry::CORE, 1, SettingsOutcome::Changed),
        );
        $this->journal->runUnkeyed(
            new SetSettingCommand(
                new SettingReference(SettingRegistry::CORE, 'display_name'),
                new TextSettingValue('Renamed'),
                0,
            ),
        );

        $this->journal->assertDispatched(
            SetSettingCommand::class,
            ['setting' => new SettingReference(SettingRegistry::CORE, 'display_name')],
        );
        $this->assertThrows(
            fn () => $this->journal->assertDispatched(
                SetSettingCommand::class,
                ['setting' => new SettingReference(SettingRegistry::CORE, 'title')],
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
        $this->journal->actAs('Owner');
        $owner = ActorReference::of($this->journal->ownerUser());
        $command = new RenameAccountCommand(strtolower((string) Str::ulid()), 'Writing')->withDispatcher($owner);
        $call = CommandCall::of($command, CommandOwner::CORE, false)->passedThrough(LogCommand::class);
        $this->app->make(CommandEnd::class)->finish($call, fn () => null);

        $this->assertThrows(
            fn () => $this->journal->assertPassedEveryMiddleware(RenameAccountCommand::class),
            AssertionFailedError::class,
        );
    }

    public function test_a_recorder_verb_before_the_recorder_is_set_up_is_refused(): void
    {
        $this->assertThrows(
            fn () => $this->journal->dispatched(),
            fn (FixtureRefused $refused) => $refused->type === FixtureRefusalType::NoRecorder,
        );
    }

    public function test_an_identity_reply_to_a_command_that_returns_a_record_comes_back_as_that_identity(): void
    {
        $this->journal->owner()->agent('Ada')->sharedInbox('Owner', 'Ada')->recordCommands();
        $inbox = RecordIdentity::read(new Inbox()->getMorphClass(), strtolower((string) Str::ulid()));
        $this->journal->recorderReply(OpenInboxCommand::class, $inbox);
        $members = [ActorReference::of($this->journal->agentCalled('Ada'))];

        $this->assertEquals($inbox, $this->journal->run(new OpenInboxCommand($members, 'Notes'))->get());
    }

    public function test_a_reply_its_handler_could_not_give_is_refused(): void
    {
        $this->journal->owner()->agent('Ada')->sharedInbox('Owner', 'Ada')->recordCommands();

        $members = [ActorReference::of($this->journal->agentCalled('Ada'))];

        $this->assertThrows(
            fn () => $this->journal->recorderReply(OpenInboxCommand::class, 7),
            RecordedReplyRefused::class,
        );
        $this->assertThrows(
            fn () => $this->journal->run(new OpenInboxCommand($members, 'Notes'))->get()->id,
            RecordedReplyRefused::class,
        );
    }
}
