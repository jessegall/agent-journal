<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Pages;

use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Http\Pages\CommentsIndexPage;
use Domain\Comments\Resources\CommentResource;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsBookmarks;

#[PageTest(CommentsIndexPage::class)]
final class CommentsIndexPageTest extends EngineTestCase
{
    use SeedsBookmarks;

    public function test_the_comments_show_newest_number_first(): void
    {
        $this->comment();

        $newest = $this->comment();

        $this->get('/comments')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('frame.title', 'Comments')
            ->has('results.items', 2)
            ->where('results.items.0.key', $newest->id));
    }

    private function comment(): CommentResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateCommentCommand(
                CreateCommentData::new(text: 'This needs a test.', record: 'bookmark:01JAAAAAAAAAAAAAAAAAAAAAAA'),
            ),
        );
    }
}
