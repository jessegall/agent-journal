<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Http;

use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\RecordMomentRegistry;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CommentMomentData;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Http\AnswerMoments;
use Domain\Comments\Models\Comment;
use Domain\Comments\Resources\CommentResource;
use Domain\Comments\Tests\Support\CommentsOnTask;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(AnswerMoments::class)]
final class AnswerMomentsTest extends EngineTestCase
{
    use CommentsOnTask;

    public function test_an_answer_of_an_agent_shows_in_its_chat_with_the_comment_and_the_record(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $record = $this->taskOf($user);
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$user, $agent]);
        $asked = $this->dispatch(new CreateCommentCommand(CreateCommentData::new('Which words?', $record)));

        $this->assertDatabaseMissing('chat_marks', ['inbox_id' => $chat->id]);

        $this->workInRun($agent, $chat->id);

        $answer = $this->asActor($agent, fn (): CommentResource => $this->dispatch(
            new CreateCommentCommand(CreateCommentData::new('All of them.', $record), new Some($asked->id)),
        ));

        $reference = RecordReference::to(Comment::class, $answer->id);
        $moment = $this->domain(RecordMomentRegistry::class)->momentsOf([$reference])[$reference->toText()];

        $this->assertSame($reference->toText(), ChatMark::query()->inInbox($chat->id)->sole()->record()->get()->toText());
        $this->assertInstanceOf(CommentMomentData::class, $moment);
        $this->assertSame(['Which words?', 'All of them.'], [$moment->question, $moment->answer]);
        $this->assertStringContainsString('Write the guide', $moment->title);
        $this->assertSame($record, $moment->about);
    }

    public function test_a_comment_that_answers_none_stays_out_of_the_chat(): void
    {
        $agent = $this->agentActor();
        $record = $this->taskOf($agent);
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$agent]);

        $this->workInRun($agent, $chat->id);

        $this->asActor($agent, fn (): CommentResource => $this->dispatch(
            new CreateCommentCommand(CreateCommentData::new('A remark.', $record)),
        ));

        $this->assertDatabaseMissing('chat_marks', ['inbox_id' => $chat->id]);
    }
}
