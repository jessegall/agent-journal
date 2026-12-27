<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Tags\Mcp\TagsOverviewExtension;
use Domain\Tasks\Mcp\Tools\TaskOverviewTool;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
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
}
