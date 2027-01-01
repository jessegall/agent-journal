<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Tags\Mcp\TagsOverviewExtension;
use Domain\Tasks\Mcp\Tools\TaskOverviewTool;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;
use Tests\Tags\SeedsTagExamples;

#[TestSubject(TagsOverviewExtension::class)]
final class TagsOverviewExtensionTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsTagExamples;

    public function test_a_task_is_read_with_its_tags_in_the_order_it_got_them(): void
    {
        $this->actor();

        $task = $this->task();

        $this->tag('stock', $task);
        $this->tag('prices', $task, $this->task('Another'));

        JournalServer::tool(TaskOverviewTool::class, ['task' => Str::after($task, ':')])
            ->assertSee('"tags":["stock","prices"]');
    }

    public function test_the_last_of_more_tags_than_one_query_reads_still_comes(): void
    {
        $this->actor();

        $task = $this->task();

        $this->tag('stock', $task);
        $this->copyTag('stock', 500);

        JournalServer::tool(TaskOverviewTool::class, ['task' => Str::after($task, ':')])
            ->assertHasNoErrors()
            ->assertSee('"copy 500"]');
    }

    /**
     * Gives the record of the tag so many more tags, named by their place.
     */
    #[WritesRecords('more tags on a record than a test has time to give one by one')]
    private function copyTag(string $name, int $count): void
    {
        $tag = (array) DB::table('tags')->where('name', $name)->first();
        $tagged = (array) DB::table('tagged_records')->where('tag_id', $tag['id'])->first();

        foreach (range(1, $count) as $number) {
            $tagId = strtolower((string) Str::ulid());

            DB::table('tags')->insert([...$tag, 'id' => $tagId, 'name' => "copy {$number}", 'key' => "copy {$number}"]);
            DB::table('tagged_records')->insert([
                ...$tagged,
                'id' => strtolower((string) Str::ulid()),
                'tag_id' => $tagId,
            ]);
        }
    }
}
