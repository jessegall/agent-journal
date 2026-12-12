<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Comments\CommentsStore;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Http\Pages\CommentShowPage;
use Domain\Comments\Resources\CommentResource;
use Inertia\Testing\AssertableInertia;

#[Tests(CommentShowPage::class)]
final class CommentShowPageTest extends EngineTestCase
{
    public function test_the_comment_shows_beside_the_list(): void
    {
        $comment = $this->comment();

        $this->get("/comments/{$comment->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('comments/Index')
            ->where('selectedKey', $comment->id)
            ->where('frame.slotComponent.path', 'components/reader/RecordReader')
            ->where('reader.meta', "Comment {$comment->number}")
            ->where('reader.title', 'This needs a test.')
            ->where('reader.primaryActions.0.label', 'Reply'));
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

        return $this->domain(CommentsStore::class)->create(CreateCommentData::from([
            'text' => 'This needs a test.',
            'record' => 'task:01JAAAAAAAAAAAAAAAAAAAAAAA',
        ]));
    }
}
