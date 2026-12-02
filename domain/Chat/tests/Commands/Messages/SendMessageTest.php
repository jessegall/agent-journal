<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands\Messages;

use App\Agents\Commands\SubmitSubagentReport\SubmitSubagentReportCommand;
use App\Agents\Enums\ActivityType;
use App\Agents\Exceptions\SubagentMessageRefused;
use App\Agents\Models\ActivityEntry;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\Exceptions\CommandInputInvalid;
use App\Inboxes\Models\InboxMember;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Events\DelegationMessageSent;
use App\Messages\Events\MessageSent;
use App\Messages\Exceptions\InboxUnavailable;
use App\Messages\Models\Message;
use App\Profiles\Data\DelegationPolicy;
use App\Profiles\Data\ProfileBase;
use App\Projects\Exceptions\CrossProjectEdge;
use App\Support\ActorReference;
use App\Support\DomainRegistry;
use Carbon\CarbonImmutable;
use Domain\Chat\Tests\Fixtures\ChatFixtures;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\Fixtures\Communication\FailingMessageListener;
use Tests\Fixtures\Profiles\TestProposals;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * A member sends to an inbox under its next number, a reply names its target and a resend gives back the same message;
 * a foreign inbox, unknown target or blank body is refused; an agent never writes to another project's agent, but an
 * owner's chat with one delivers. A child's message into its open job's pair is progress on that job.
 */
#[TestsCommand(SendMessageCommand::class)]
final class SendMessageTest extends TestCase
{
    use CommitsHookRows;

    private const string BUILD_NOTICE = 'The build is green.';

    private const string BODY_REQUIRED = 'body: The body field is required.';

    private const array TABLES = [
        'users',
        'agents',
        'projects',
        'inboxes',
        'inbox_members',
        'assignments',
        'command_receipts',
        'messages',
        'agent_sessions',
        'session_tokens',
        'agent_stacks',
        'hook_calls',
        'links',
        'plans',
        'rules',
        'activity_entries',
    ];

    private string $ownInboxId;

    private string $builderInboxId;

    private AgentSession $session;

    private string $chatInboxId;

    /**
     * @var list<string>
     */
    private array $received = [];

    private const string SAVED_TEXT = 'Still saved.';

    /**
     * Every installed domain, since the chat send route the page posts to is the Chat domain's.
     */
    protected static function bootedDomains(): array
    {
        return DomainRegistry::installedClasses(dirname(__DIR__, 5));
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->agent('Builder', 'read-only-helper')->owner();
        $this->ownInboxId = $this->journal->inboxCalled('Owner')->id;
        $this->builderInboxId = $this->journal->inboxCalled('Builder')->id;
    }

    public function test_a_sent_message_keeps_its_text_and_sender_under_the_inboxs_next_number(): void
    {
        Event::fake([MessageSent::class]);
        $firstId = $this->journal->run(new SendMessageCommand($this->ownInboxId, 'First.'));
        $messageId = $this->journal->run(new SendMessageCommand($this->ownInboxId, self::BUILD_NOTICE));

        $message = Message::query()->findOrFail($messageId);
        $this->assertSame(self::BUILD_NOTICE, $message->body);
        $this->assertSame($this->ownInboxId, $message->inbox_id);
        $this->assertSame(ActorReference::of($this->journal->ownerUser())->id, $message->sender_id);
        $this->assertSame(Message::query()->findOrFail($firstId)->number + 1, $message->number);
        Event::assertDispatched(MessageSent::class, fn (MessageSent $sent) => $sent->messageId === $messageId);
    }

    public function test_a_reply_names_its_target_by_number_and_an_unknown_number_sends_nothing(): void
    {
        $targetId = $this->journal->run(new SendMessageCommand($this->ownInboxId, 'Ready?'));
        $target = Message::query()->findOrFail($targetId);

        $replyId = $this->journal->run(new SendMessageCommand($this->ownInboxId, 'Yes.', $target->number));

        $this->assertSame($targetId, Message::query()->findOrFail($replyId)->target_message_id);

        $this->assertThrows(
            fn () => $this->journal->run(new SendMessageCommand($this->ownInboxId, 'To nothing.', $target->number + 5)),
            ModelNotFoundException::class,
        );

        $this->assertSame(2, Message::query()->withoutGlobalScopes()->count());
    }

    public function test_the_same_request_sent_again_gives_back_the_same_message(): void
    {
        $key = (string) Str::ulid();
        $command = new SendMessageCommand($this->ownInboxId, 'Once.');

        $first = $this->journal->run($command, $key);
        $this->journal->actAs('Owner');
        $second = $this->journal->run($command, $key);

        $this->assertSame($first, $second);
        $this->assertSame(1, Message::query()->count());
    }

    public function test_an_inbox_the_sender_is_not_attached_to_refuses_and_leaves_no_message(): void
    {
        $this->assertThrows(
            fn () => $this->journal->run(new SendMessageCommand($this->builderInboxId, 'Not mine to send.')),
            InboxUnavailable::class,
        );

        $this->assertThrows(
            fn () => $this->journal->run(new SendMessageCommand((string) Str::ulid(), 'Nowhere.')),
            InboxUnavailable::class,
        );

        $this->assertSame(0, Message::query()->withoutGlobalScopes()->count());
    }

    public function test_a_blank_message_is_refused_naming_its_body_and_nothing_is_sent(): void
    {
        $this->assertThrows(
            fn () => $this->journal->run(new SendMessageCommand($this->ownInboxId, "  \n")),
            CommandInputInvalid::class,
            self::BODY_REQUIRED,
        );

        $this->assertSame(0, Message::query()->withoutGlobalScopes()->count());
    }

    public function test_a_sent_message_keeps_its_indentation(): void
    {
        $this->session = $this->journal->idleAgent('Chat builder')
            ->startSession('Chat builder', 'Chat builder')
            ->sessionCalled('Chat builder');

        $agent = $this->journal->agentCalled('Chat builder');

        $this->chatInboxId = $this->journal->fixtures(ChatFixtures::class)->pairChat(
            ActorReference::of($this->journal->ownerUser()),
            ActorReference::of($agent),
        )->id;

        $body = <<<'TEXT'
          Please check:
            - the indented line

        then answer.  

        TEXT;

        $this->journal->run(new SendMessageCommand($this->chatInboxId, $body));

        $this->assertSame([$body], Message::query()->withoutGlobalScopes()->pluck('body')->all());
    }

    public function test_a_refused_send_notifies_nothing_and_a_resent_request_notifies_nothing_again(): void
    {
        Event::listen(MessageSent::class, function (MessageSent $sent): void {
            $this->received[] = $sent->messageId;
        });

        $this->assertThrows(
            fn () => $this->journal->run(new SendMessageCommand((string) Str::ulid(), 'Nowhere.')),
            InboxUnavailable::class,
        );

        $key = (string) Str::ulid();
        $command = new SendMessageCommand($this->pairInboxId(), 'Once.');

        $first = $this->journal->run($command, $key);
        $this->journal->run($command, $key);

        $this->assertSame([$first], $this->received);
    }

    // A failing listener is never swallowed. The message stays saved, the listeners after it
    // still hear the fact, and the failure is reported, never thrown to the sender.
    public function test_a_failing_listener_leaves_the_message_saved_and_received_and_is_reported(): void
    {
        Event::listen(MessageSent::class, FailingMessageListener::class.'@handle');

        Event::listen(MessageSent::class, function (MessageSent $sent): void {
            $this->received[] = $sent->messageId;
        });

        $this->journal->expectListenerFailure(FailingMessageListener::class);

        $this->journal->run(new SendMessageCommand($this->pairInboxId(), self::SAVED_TEXT));

        $message = Message::query()->where('body', self::SAVED_TEXT)->sole();
        $this->assertSame([$message->id], $this->received);
    }

    public function test_an_agents_message_into_an_inbox_a_user_is_attached_to_is_a_post_of_that_agent(): void
    {
        $builder = $this->journal->agentCalled('Builder');
        InboxMember::create($this->ownInboxId, ActorReference::of($builder), CarbonImmutable::now());
        $this->journal->actAsAgentId($builder->id);

        $this->journal->run(new SendMessageCommand($this->ownInboxId, 'The build is green.'));

        $entry = ActivityEntry::query()->sole();
        $this->assertSame(ActivityType::Posted, $entry->type);
        $this->assertSame($builder->id, $entry->actor()->id);
    }

    public function test_an_agents_message_keeps_the_driver_it_was_written_on_and_a_users_keeps_none(): void
    {
        $builder = $this->journal->agentCalled('Builder');
        InboxMember::create($this->ownInboxId, ActorReference::of($builder), CarbonImmutable::now());
        $ownersId = $this->journal->run(new SendMessageCommand($this->ownInboxId, 'Build it.'));
        $this->journal->actAsAgentId($builder->id);

        $buildersId = $this->journal->run(new SendMessageCommand($this->ownInboxId, 'The build is green.'));

        $this->assertNull(Message::query()->findOrFail($ownersId)->driver_key);
        $this->assertSame(
            AgentSession::findLiveOf($builder->id)?->driver_key,
            Message::query()->findOrFail($buildersId)->driver_key,
        );
        $this->assertNotNull(Message::query()->findOrFail($buildersId)->driver_key);
    }

    public function test_messages_between_agents_alone_are_not_recorded(): void
    {
        $this->journal->agent('Reviewer', 'read-only-helper');
        $builder = $this->journal->agentCalled('Builder');
        $inboxId = $this->journal->inboxCalled('Reviewer')->id;
        InboxMember::create($inboxId, ActorReference::of($builder), CarbonImmutable::now());
        $this->journal->actAsAgentId($builder->id);

        $this->journal->run(new SendMessageCommand($inboxId, 'Over to you.'));

        $this->assertSame(0, ActivityEntry::query()->count());
    }

    public function test_an_agent_writing_to_the_inbox_of_an_agent_of_another_project_is_refused(): void
    {
        $this->journal->project('Shop')->agent('Cy', 'agent', 'Shop');
        $cyInbox = $this->journal->inboxCalled('Cy');
        InboxMember::create($cyInbox->id, $this->journal->actorCalled('Builder'), CarbonImmutable::now());

        $this->journal->actAs('Builder')->assertRefused(
            CrossProjectEdge::class,
            fn () => $this->journal->run(new SendMessageCommand($cyInbox->id, 'Across.')),
        );

        $this->assertSame(0, Message::query()->withoutGlobalScopes()->where('inbox_id', $cyInbox->id)->count());
    }

    public function test_an_owners_chat_with_an_agent_of_another_project_still_delivers(): void
    {
        $this->journal->project('Shop')->agent('Cy', 'agent', 'Shop')->sharedInbox('Owner', 'Cy');
        $chat = $this->journal->sharedInboxOf('Owner', 'Cy');

        $messageId = $this->journal->actAs('Owner')->run(new SendMessageCommand($chat->id, 'To both.'));

        $this->assertSame($chat->id, Message::query()->withoutGlobalScopes()->findOrFail($messageId)->inbox_id);
    }

    public function test_a_child_whose_delegated_work_ended_takes_no_more_messages(): void
    {
        $lead = TestProposals::profile('lead', ProfileBase::agent(), delegation: new DelegationPolicy(['read-only-helper']));

        $this->journal->activatedProfile(TestProposals::of($lead))->installInboxes()->agent('Lead', 'lead')
            ->delegatedJob('Lead', 'Reader', 'Read the code.');

        $job = $this->journal->jobOf('Reader');
        $this->journal->runAs('Reader', new SubmitSubagentReportCommand($job->id, 'Done.'));
        $this->expectExceptionObject(SubagentMessageRefused::jobEnded($job->child_agent_id));

        $this->journal->runAs('Lead', new SendMessageCommand($job->inbox_id, self::BUILD_NOTICE));
    }

    public function test_a_childs_message_into_its_open_jobs_pair_is_progress_on_the_job(): void
    {
        $lead = TestProposals::profile('lead', ProfileBase::agent(), delegation: new DelegationPolicy(['read-only-helper']));

        $this->journal->activatedProfile(TestProposals::of($lead))->installInboxes()->agent('Lead', 'lead')
            ->delegatedJob('Lead', 'Reader', 'Read the code.');

        $job = $this->journal->jobOf('Reader');
        Event::fake([MessageSent::class, DelegationMessageSent::class]);

        $progressId = $this->journal->runAs('Reader', new SendMessageCommand($job->inbox_id, self::BUILD_NOTICE));
        $progress = Message::findWithId($progressId);

        $this->assertSame(
            [$job->id, $job->brief_message_id],
            [$progress->subagent_job_id, $progress->target_message_id],
        );

        $this->assertNull($this->journal->jobOf('Reader')->settled_at);

        Event::assertDispatched(
            DelegationMessageSent::class,
            fn (DelegationMessageSent $sent) => $sent->jobId === $job->id,
        );

        Event::assertNotDispatched(MessageSent::class);
    }

    private function pairInboxId(): string
    {
        return $this->journal->fixtures(ChatFixtures::class)->pairChat(
            ActorReference::of($this->journal->ownerUser()),
            ActorReference::of($this->journal->agentCalled('Builder')),
        )->id;
    }
}
