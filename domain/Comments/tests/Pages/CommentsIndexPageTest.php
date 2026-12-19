<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Http\Pages\CommentsIndexPage;
use Domain\Comments\Resources\CommentResource;
use Inertia\Testing\AssertableInertia;

#[PageTest(CommentsIndexPage::class)]
final class CommentsIndexPageTest extends EngineTestCase
{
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
                CreateCommentData::new(text: 'This needs a test.', record: 'task:01JAAAAAAAAAAAAAAAAAAAAAAA'),
            ),
        );
    }
}
