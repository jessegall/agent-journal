<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Pages;

use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Http\Pages\CommentsIndexPage;
use Domain\Comments\Resources\CommentResource;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsBookmarks;

#[TestSubject(CommentsIndexPage::class)]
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

    public function test_a_comment_reads_as_plain_words(): void
    {
        $this->comment("**Done:** see [the site](https://example.com).\n\n| Time | Seen |\n|---|---|\n| 09:00 | One |");

        $this->get('/comments')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.label', 'Done: see the site. Time Seen 09:00 One'));
    }

    private function comment(string $text = 'This needs a test.'): CommentResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateCommentCommand(
                CreateCommentData::new(text: $text, record: 'bookmark:01JAAAAAAAAAAAAAAAAAAAAAAA'),
            ),
        );
    }
}
