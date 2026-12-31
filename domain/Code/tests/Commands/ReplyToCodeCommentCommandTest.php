<?php

declare(strict_types=1);

namespace Domain\Code\Tests\Commands;

use App\Http\Actions\ReaderActionAddress;
use Domain\Code\Commands\ReplyToCodeComment\ReplyToCodeCommentCommand;
use Domain\Code\Tests\Support\SeedsCodeComments;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReplyToCodeCommentCommand::class)]
final class ReplyToCodeCommentCommandTest extends EngineTestCase
{
    use SeedsCodeComments;
    use SeedsInbox;

    public function test_an_answer_is_a_reply_to_the_message_of_the_comment_in_its_chat(): void
    {
        $person = $this->actor();
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Webshop')));
        $chat = $this->openInbox('Shop', [$person]);
        $comment = $this->commentOn($project->id, $chat->id, 'a.ts', 3, 'Round this.');
        $address = ReaderActionAddress::of(ReplyToCodeCommentCommand::class, $comment->id);

        $this->post($address, ['text' => 'To cents.'])->assertRedirect();

        $reply = $this->app->make(InboxesApi::class)
            ->findMessages(MessageFilters::inInbox($chat->id)->answering($comment->message_id))
            ->sole();

        $this->assertSame('To cents.', $reply->body);
    }
}
