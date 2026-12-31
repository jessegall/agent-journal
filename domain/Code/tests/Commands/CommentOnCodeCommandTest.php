<?php

declare(strict_types=1);

namespace Domain\Code\Tests\Commands;

use App\Http\Actions\ReaderActionAddress;
use Domain\Code\Commands\CommentOnCode\CommentOnCodeCommand;
use Domain\Code\Models\CodeComment;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Illuminate\Support\Collection;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CommentOnCodeCommand::class)]
final class CommentOnCodeCommandTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_the_comment_goes_into_the_chat_as_a_message_under_the_lines(): void
    {
        $person = $this->actor();
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Webshop')));
        $chat = $this->openInbox('Shop', [$person]);
        $block = "[a.ts · lines 1–2](/projects/{$project->id}/code/a.ts#L1-2)\n\n```ts lines=1-2\none\ntwo\n```";
        $address = ReaderActionAddress::of(CommentOnCodeCommand::class, $project->id);

        $lines = [
            'block' => $block,
            'text' => 'Round this.',
            'path' => 'a.ts',
            'firstLine' => 1,
            'code' => "one\ntwo",
        ];

        $this->post($address, [
            ...$lines,
            'inbox' => $chat->id,
            'isQuestion' => 0,
        ])->assertRedirect();

        $comment = CodeComment::query()->inProject($project->id)->atPath('a.ts')->sole();

        $this->assertSame($chat->id, $comment->inbox_id);
        $this->assertFalse($comment->is_resolved);

        $message = $this->messagesOf($chat->id)->sole();

        $this->assertSame("{$block}\n\nRound this.", $message->body);
        $this->assertSame($person->actorId(), $message->actorId);
    }

    public function test_a_comment_without_words_is_refused(): void
    {
        $person = $this->actor();
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Webshop')));
        $chat = $this->openInbox('Shop', [$person]);
        $address = ReaderActionAddress::of(CommentOnCodeCommand::class, $project->id);

        $lines = [
            'block' => 'lines',
            'text' => '',
            'path' => 'a.ts',
            'firstLine' => 1,
            'code' => 'one',
        ];

        $this->withExceptionHandling()
            ->post($address, [
                ...$lines,
                'inbox' => $chat->id,
                'isQuestion' => 0,
            ])
            ->assertInvalid('text');

        $this->assertCount(0, $this->messagesOf($chat->id));
    }

    private function messagesOf(string $inboxId): Collection
    {
        return $this->app->make(InboxesApi::class)->findMessages(MessageFilters::inInbox($inboxId))->values();
    }
}
