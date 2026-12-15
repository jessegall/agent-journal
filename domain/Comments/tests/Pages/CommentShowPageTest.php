<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Comments\CommentsApi;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Http\Pages\CommentShowPage;
use Domain\Comments\Resources\CommentResource;
use Inertia\Testing\AssertableInertia;

#[Tests(CommentShowPage::class)]
final class CommentShowPageTest extends EngineTestCase
{
    private const string REPLY = 'Done.';

    public function test_the_comment_shows_beside_the_list(): void
    {
        $comment = $this->comment();

        $this->get("/comments/{$comment->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('selectedKey', $comment->id)
            ->where('frame.slotComponent.path', 'components/reader/RecordReader')
            ->where('reader.meta', "Comment {$comment->number}")
            ->where('reader.title', 'This needs a test.')
            ->where('reader.menu.groups.0.items.0.label', 'Reply'));
    }

    public function test_the_reply_form_replies_to_the_comment(): void
    {
        $comment = $this->comment();
        $forms = $this->get("/comments/{$comment->id}")->inertiaProps('reader.menu.forms');
        $reply = array_find($forms, static fn (array $form): bool => $form['dialog'] === 'comments.reply');

        $this->from("/comments/{$comment->id}")->post($reply['url'], ['text' => self::REPLY])->assertRedirect("/comments/{$comment->id}");

        $this->assertDatabaseHas('comments', [
            'text' => self::REPLY,
            'replies_to_comment_id' => $comment->id,
        ]);
    }

    public function test_an_unknown_comment_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/comments/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }

    private function comment(): CommentResource
    {
        $this->actor();

        return $this->domain(CommentsApi::class)->create(CreateCommentData::from([
            'text' => 'This needs a test.',
            'record' => 'task:01JAAAAAAAAAAAAAAAAAAAAAAA',
        ]));
    }
}
