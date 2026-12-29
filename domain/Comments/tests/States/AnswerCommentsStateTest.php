<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Some;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Commands\DeleteComment\DeleteCommentCommand;
use Domain\Comments\Commands\ReadComment\ReadCommentCommand;
use Domain\Comments\Commands\ResolveComment\ResolveCommentCommand;
use Domain\Comments\Commands\UpdateComment\UpdateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Data\UpdateCommentData;
use Domain\Comments\Events\CommentCreated;
use Domain\Comments\Events\CommentDeleted;
use Domain\Comments\Events\CommentResolved;
use Domain\Comments\Resources\CommentResource;
use Domain\Comments\States\AnswerCommentsState;
use Domain\Comments\Tests\Support\CommentsOnBookmark;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CopiesRecords;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordsStateEventDelivery;

#[TestSubject(AnswerCommentsState::class)]
final class AnswerCommentsStateTest extends EngineTestCase
{
    use CommentsOnBookmark;
    use CopiesRecords;
    use RecordsStateEventDelivery;

    private Actor $user;

    private Actor $agent;

    private CommentResource $comment;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([StartWithNotice::class]);

        $this->user = $this->actor();
        $this->agent = $this->agentActor();
        $this->comment = $this->commentOf($this->user, $this->bookmarkOf($this->agent));
    }

    public function test_a_comment_the_agent_read_holds_its_stop_once(): void
    {
        $this->read();

        $this->assertTrue($this->isRemindedAtStop());
        $this->assertFalse($this->isRemindedAtStop());
    }

    public function test_a_comment_the_agent_was_not_shown_yet_holds_no_stop(): void
    {
        $this->assertFalse($this->isRemindedAtStop());
    }

    public function test_an_answered_comment_holds_no_stop(): void
    {
        $this->read();

        $data = CreateCommentData::new('Done.', $this->comment->record);
        $this->addUnrelatedWait();
        $recipients = $this->recordStateEventDelivery(CommentCreated::class);

        $this->asActor(
            $this->agent,
            fn () => $this->dispatch(new CreateCommentCommand($data, new Some($this->comment->id))),
        );

        $this->assertFalse($this->isRemindedAtStop());
        $this->assertSame([$this->agent->actorId()], $recipients->all());
    }

    #[WritesRecords('more than 200 newer comments, which a test has no time to make one by one')]
    public function test_an_answered_comment_holds_no_stop_when_its_talk_is_older_than_the_visible_comments(): void
    {
        $this->read();
        $this->addReadComments(201);

        $lastNumber = (int) DB::table('comments')->max('number');
        DB::select("SELECT setval('comments_number_seq'::regclass, ?::bigint)", [$lastNumber]);

        $data = CreateCommentData::new('Done.', $this->comment->record);
        $recipients = $this->recordStateEventDelivery(CommentCreated::class);

        $this->asActor(
            $this->agent,
            fn () => $this->dispatch(new CreateCommentCommand($data, new Some($this->comment->id))),
        );

        $this->assertFalse($this->isRemindedAtStop());
        $this->assertSame([$this->agent->actorId()], $recipients->all());
    }

    public function test_a_talk_that_is_dealt_with_holds_no_stop(): void
    {
        $this->read();
        $this->addUnrelatedWait();
        $recipients = $this->recordStateEventDelivery(CommentResolved::class);

        $this->dispatch(new ResolveCommentCommand($this->comment->id));

        $this->assertFalse($this->isRemindedAtStop());
        $this->assertSame([$this->agent->actorId()], $recipients->all());
    }

    public function test_a_talk_the_agent_resolves_with_its_tool_holds_no_stop(): void
    {
        $this->read();

        $data = UpdateCommentData::new(isResolved: true);

        $this->asActor($this->agent, fn () => $this->dispatch(new UpdateCommentCommand($this->comment->id, $data)));

        $this->assertFalse($this->isRemindedAtStop());
    }

    public function test_a_deleted_comment_holds_no_stop(): void
    {
        $this->read();
        $this->addUnrelatedWait();
        $recipients = $this->recordStateEventDelivery(CommentDeleted::class);

        $this->dispatch(new DeleteCommentCommand($this->comment->id));

        $this->assertFalse($this->isRemindedAtStop());
        $this->assertSame([$this->agent->actorId()], $recipients->all());
    }

    /**
     * Adds comments to the record that the agent read already, each a talk of its own.
     */
    #[WritesRecords('more comments than a test has time to make one by one, each read by the agent')]
    private function addReadComments(int $count): void
    {
        $receipt = (array) DB::table('comment_receipts')->where('comment_id', $this->comment->id)->first();
        $receipts = [];

        foreach ($this->copyRecord('comments', $this->comment->id, $count) as $commentId) {
            $receipts[] = [...$receipt, 'id' => strtolower((string) Str::ulid()), 'comment_id' => $commentId];
        }

        DB::table('comment_receipts')->insert($receipts);
    }

    /**
     * Gives another agent a comment to answer on a different task.
     */
    private function addUnrelatedWait(): void
    {
        $other = $this->agentActor();
        $task = $this->bookmarkOf($other);
        $comment = $this->commentOf($this->user, $task);

        $this->dispatch(new ReadCommentCommand($comment->id, $other->actorId()));
    }

    public function test_a_waiting_comment_holds_a_stop_again_after_a_compaction(): void
    {
        $this->read();
        $this->hook('Stop');
        $this->hook('SessionStart', ['source' => 'compact']);

        $this->assertTrue($this->isRemindedAtStop());
    }

    /**
     * Records that the agent read the comment, as its notice does.
     */
    private function read(): void
    {
        $this->dispatch(new ReadCommentCommand($this->comment->id, $this->agent->actorId()));
    }

    /**
     * Whether a stop of the agent is answered with the comment it left.
     */
    private function isRemindedAtStop(): bool
    {
        $reason = $this->hook('Stop')->reason->getOrElse('');

        return str_contains($reason, "Still waiting for you: comment:{$this->comment->id}");
    }

    /**
     * What the journal answers to a hook of the agent.
     *
     * @param  string  $event
     * @param  array<string, mixed>  $payload
     * @return HookResponse
     */
    private function hook(string $event, array $payload = []): HookResponse
    {
        $command = new ListenHookCommand($this->agent->actorId(), new HookCall($event, $payload, ToolType::Shell));

        return $this->asActor($this->agent, fn (): HookResponse => $this->dispatch($command));
    }
}
