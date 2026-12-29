<?php

declare(strict_types=1);

namespace Tests\Comments;

use App\Engine\Records\RecordReference;
use App\Mcp\JournalServer;
use App\Mcp\Tools\SearchTool;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Mcp\Tools\IndexCommentsTool;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Models\Document;
use Domain\Notes\Models\Note;
use Domain\Notes\Tests\Support\SeedsNotes;
use Domain\Tags\Mcp\Tools\ReadTagTool;
use Domain\Tags\Tests\Support\SeedsTags;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Models\Task;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(IndexCommentsTool::class)]
final class IndexCommentsToolTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;
    use SeedsInbox;
    use SeedsNotes;
    use SeedsTags;

    public function test_an_agent_that_lists_across_five_types_of_records_sends_no_query_twice(): void
    {
        $user = $this->actor();

        $records = [
            $this->bookmarkReference(),
            RecordReference::to(Inbox::class, $this->inboxWith($user)->id)->toText(),
            RecordReference::to(Task::class, $this->dispatch(new CreateTaskCommand(CreateTaskData::new('Count')))->id)
                ->toText(),
            RecordReference::to(Note::class, $this->note($this->project()->id, 'Stock', 'Ten')->id)->toText(),
            RecordReference::to(
                Document::class,
                $this->dispatch(new CreateDocumentCommand(CreateDocumentData::new('Plan')))->id,
            )->toText(),
        ];

        foreach ($records as $record) {
            $this->dispatch(new CreateCommentCommand(CreateCommentData::new('Zebra', $record)));
        }

        // A chat takes no tags.
        $this->tag('stock', $records[0], ...array_slice($records, 2));

        $this->asActor($this->agentActor(), function (): void {
            $calls = [
                'comments_index' => [IndexCommentsTool::class, []],
                'tags_read' => [ReadTagTool::class, ['tag' => 'stock']],
                'search' => [SearchTool::class, ['words' => 'Zebra', 'owner' => 'all']],
            ];

            foreach ($calls as $name => [$tool, $arguments]) {
                $sent = [];
                $asked = $this->queriesOn('agents', function () use ($tool, $arguments, &$sent): void {
                    $sent = $this->sentTwiceBy($tool, $arguments);
                });

                $this->assertSame([], $sent, "{$name} sends a query twice");
                $this->assertSame(array_values(array_unique($asked)), $asked, "{$name} asks twice about an agent");
            }
        });
    }

    /**
     * The queries a call of the tool sends to the database more than once, each with its values.
     *
     * @param  class-string  $tool
     * @param  array<string, string>  $arguments
     * @return list<string>
     */
    private function sentTwiceBy(string $tool, array $arguments): array
    {
        $sent = [];
        $isCounting = true;

        DB::listen(static function (QueryExecuted $query) use (&$sent, &$isCounting): void {
            if ($isCounting) {
                $sent[] = $query->sql.' '.json_encode($query->bindings);
            }
        });

        JournalServer::tool($tool, $arguments)->assertOk();

        $isCounting = false;

        return array_values(array_unique(array_diff_assoc($sent, array_unique($sent))));
    }
}
