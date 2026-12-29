<?php

declare(strict_types=1);

namespace Tests\Comments;

use App\Engine\Actors\Contracts\Actor;
use App\Mcp\JournalServer;
use App\Mcp\Tools\SearchTool;
use Domain\Artifacts\Tests\Support\SeedsArtifacts;
use Domain\Comments\Mcp\Tools\IndexCommentsTool;
use Domain\Comments\Models\Comment;
use Domain\Comments\Support\ShownCommentFilter;
use Domain\Comments\Tests\Support\CommentsOnBookmark;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ShownCommentFilter::class)]
final class ShownCommentFilterTest extends EngineTestCase
{
    use CommentsOnBookmark;
    use CountsDatabaseQueries;
    use SeedsAccounts;
    use SeedsArtifacts;
    use SeedsInbox;

    /**
     * More records than one query gives back.
     */
    private const int MANY = 501;

    public function test_comments_on_closed_records_stay_out_of_what_an_agent_reads_and_not_of_a_second_user(): void
    {
        $this->commentsOnRecordsThatAreGone();

        $writer = $this->actor();
        $this->commentsOnClosedRecords($writer);

        $this->actor();

        $this->asActor($this->agentActor(), function (): void {
            $this->assertSame(['Zebra for all'], $this->textsReadByViewer());

            JournalServer::tool(IndexCommentsTool::class)
                ->assertSee(['Zebra for all', '"total":1'])
                ->assertDontSee(['Zebra in the chat', 'Zebra on the artifact']);

            JournalServer::tool(SearchTool::class, ['words' => 'Zebra', 'owner' => 'all'])
                ->assertSee('Zebra for all')
                ->assertDontSee(['Zebra in the chat', 'Zebra on the artifact']);
        });

        $this->assertEqualsCanonicalizing(
            ['Zebra for all', 'Zebra in the chat', 'Zebra on the artifact'],
            $this->textsReadByViewer(),
        );

        $this->get('/comments')->assertInertia(fn (AssertableInertia $page) => $page->has('results.items', 3));
    }

    public function test_one_comment_is_decided_as_the_list_decides_it(): void
    {
        $writer = $this->actor();
        $this->commentsOnClosedRecords($writer);

        $viewer = $this->actor();
        $agent = $this->agentActor();

        foreach (Comment::query()->get() as $comment) {
            $this->assertSame($comment->text === 'Zebra for all', $comment->isVisibleTo($agent), $comment->text);
            $this->assertTrue($comment->isVisibleTo($viewer), $comment->text);
        }
    }

    public function test_a_list_asks_as_often_however_many_records_have_comments(): void
    {
        $writer = $this->actor();
        $this->commentsOnClosedRecords($writer);
        $this->actor();
        // What the first list of a viewer reads once is read before the count.
        $this->textsReadByViewer();

        $few = count($this->questionsOf($this->textsReadByViewer(...)));

        $this->commentsOnRecordsThatAreGone();

        $this->assertCount($few, $this->questionsOf($this->textsReadByViewer(...)));
    }

    /**
     * One comment everyone reads, one in a chat of the writer alone and one on an artifact of the writer.
     */
    private function commentsOnClosedRecords(Actor $writer): void
    {
        $chat = $this->inboxWith($writer);
        $artifact = $this->artifactOf($writer);

        $this->commentOf($writer, $this->bookmarkOf($writer), 'Zebra for all');
        $this->commentOf($writer, "inbox:{$chat->id}", 'Zebra in the chat');
        $this->commentOf($writer, "artifact:{$artifact->id}", 'Zebra on the artifact');
    }

    /**
     * The texts of the comments the actor who acts now reads.
     *
     * @return list<string>
     */
    private function textsReadByViewer(): array
    {
        $viewer = $this->current()->actor();

        return Comment::query()->visibleTo($viewer)->oldestNumberFirst()->textsOf('text');
    }

    #[WritesRecords('more commented records than a test has time to make')]
    private function commentsOnRecordsThatAreGone(): void
    {
        $rows = [];

        foreach (['artifact', 'inbox'] as $type) {
            for ($place = 1; $place <= self::MANY; $place++) {
                $rows[] = [
                    'id' => (string) Str::ulid(),
                    'actor_id' => 'nobody',
                    'number' => 1_000_000 + count($rows),
                    'text' => 'Filler',
                    'record' => sprintf('%s:%026d', $type, $place),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        DB::table('comments')->insert($rows);
    }
}
