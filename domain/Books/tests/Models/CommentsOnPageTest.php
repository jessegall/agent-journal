<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Models;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Mcp\JournalServer;
use Domain\Books\Models\BookPage;
use Domain\Books\Tests\Support\SeedsBooks;
use Domain\Comments\CommentsDomain;
use Domain\Comments\Mcp\Tools\CreateCommentTool;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(CommentsDomain::class)]
#[TestSubject(BookPage::class)]
final class CommentsOnPageTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsBooks;

    public function test_a_page_takes_comments_on_its_words_and_on_the_whole_of_it(): void
    {
        $this->actor();

        $page = $this->page($this->book(), 'Bookings', 'Slots', 'It **fits**, or it does not fit.');

        $comment = [
            'record' => "book_page:{$page->id}",
            'text' => 'Which day?',
        ];

        JournalServer::tool(CreateCommentTool::class, [
            ...$comment,
            'quote' => 'It fits',
        ])->assertHasNoErrors();

        JournalServer::tool(CreateCommentTool::class, $comment)->assertHasNoErrors();

        JournalServer::tool(CreateCommentTool::class, [
            ...$comment,
            'quote' => 'fit',
        ])->assertHasErrors([__('comments.refused.quoted_more_than_once', ['count' => 2])]);

        $this->assertDatabaseCount('comments', 2);
    }
}
