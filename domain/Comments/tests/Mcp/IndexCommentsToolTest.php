<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Mcp;

use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Mcp\JournalServer;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Mcp\Tools\IndexCommentsTool;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsBookmarks;

#[TestSubject(IndexCommentsTool::class)]
final class IndexCommentsToolTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsBookmarks;
    use SeedsInbox;
    use CountsDatabaseQueries;

    public function test_the_comments_come_a_page_at_a_time_and_the_replies_filter_narrows_them(): void
    {
        $this->actor();

        $record = "bookmark:{$this->bookmark()->id}";
        $first = $this->dispatch(new CreateCommentCommand(CreateCommentData::new('Opening', $record)));

        $this->dispatch(
            new CreateCommentCommand(CreateCommentData::new('Answer', $record), Some::create($first->id)),
        );

        JournalServer::tool(IndexCommentsTool::class, ['page_size' => 1])
            ->assertSee(['"text":"Answer"', '"total":2'])
            ->assertDontSee('"text":"Opening"');

        JournalServer::tool(IndexCommentsTool::class, ['filter' => 'replies'])
            ->assertSee(['"text":"Answer"', '"total":1']);
    }

    public function test_a_comment_on_a_chat_is_listed_only_for_who_may_open_that_chat(): void
    {
        $owner = $this->actingOwner();
        $member = $this->actor();
        $chat = RecordReference::to(Inbox::class, $this->inboxWith($member)->id);

        $this->dispatch(new CreateCommentCommand(CreateCommentData::new('Only for us', $chat->toText())));

        JournalServer::tool(IndexCommentsTool::class)->assertSee('Only for us');

        $this->actor();

        $agent = $this->agentActor();
        $this->asActor($agent, function (): void {
            $queries = $this->queriesOn('agents', function (): void {
                JournalServer::tool(IndexCommentsTool::class)->assertDontSee('Only for us');
            });

            $this->assertCount(2, $queries);
            $this->assertSame($queries, array_values(array_unique($queries)));
        });

        JournalServer::tool(IndexCommentsTool::class)->assertSee('Only for us');

        $this->asActor($owner, function (): void {
            JournalServer::tool(IndexCommentsTool::class)->assertSee('Only for us');
        });
    }
}
