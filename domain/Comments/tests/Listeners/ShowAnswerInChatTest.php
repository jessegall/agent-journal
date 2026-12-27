<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Listeners;

use App\Engine\Options\Some;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Listeners\ShowAnswerInChat;
use Domain\Comments\Tests\Support\CommentsOnBookmark;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowAnswerInChat::class)]
final class ShowAnswerInChatTest extends EngineTestCase
{
    use CommentsOnBookmark;
    use SeedsInbox;

    public function test_an_answer_an_agent_gives_in_a_chat_shows_there_and_a_first_comment_does_not(): void
    {
        Queue::fake([StartWithNotice::class]);

        $user = $this->actor();
        $agent = $this->agentActor();
        $chatId = $this->openInbox('Talk', [$user, $agent])->id;
        $record = $this->bookmarkOf($agent);
        $comment = $this->commentOf($user, $record);

        [$first, $answer] = $this->asActor($agent, function () use ($agent, $chatId, $record, $comment): array {
            $this->workInRun($agent, $chatId);

            $data = CreateCommentData::new('Done.', $record);

            return [
                $this->dispatch(new CreateCommentCommand($data)),
                $this->dispatch(new CreateCommentCommand($data, new Some($comment->id))),
            ];
        });

        $this->assertDatabaseHas('chat_marks', [
            'inbox_id' => $chatId,
            'subject' => "comment:{$answer->id}",
        ]);

        $this->assertDatabaseMissing('chat_marks', ['subject' => "comment:{$first->id}"]);
    }
}
