<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Mcp\JournalServer;
use Domain\Plugins\Commands\CancelPluginReview\CancelPluginReviewCommand;
use Domain\Plugins\Mcp\Tools\IndexPluginFilesTool;
use Domain\Plugins\Mcp\Tools\ReadPluginCheckTool;
use Domain\Plugins\Models\PluginReview;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\SeedsReviews;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;

#[TestSubject(IndexPluginFilesTool::class)]
final class IndexPluginFilesToolTest extends PluginPageTestCase
{
    use CountsDatabaseQueries;
    use SeedsReviews;

    private PluginReview $review;

    private Actor $agent;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();

        $this->useReviewableRun();

        $this->allowReviews();

        $this->review = $this->startedReview();
        $this->agent = $this->app->make(ActorResolver::class)->findActor($this->review->agent_actor_id)->get();
    }

    public function test_the_agent_of_a_review_lists_the_files_the_check_read_until_the_review_is_cancelled(): void
    {
        $run = [
            'plugin' => $this->run->plugin_id,
            'run' => $this->run->id,
        ];

        $this->asActor($this->agent, function () use ($run): void {
            JournalServer::tool(ReadPluginCheckTool::class, $run)->assertHasNoErrors()->assertSee('inline-note');

            JournalServer::tool(IndexPluginFilesTool::class, $run)
                ->assertHasNoErrors()
                ->assertSee('src/Basket.php')
                ->assertSee('"total":2');

            JournalServer::tool(IndexPluginFilesTool::class, [
                ...$run,
                'folder' => 'tests',
            ])->assertSee('"total":0');
        });

        $this->dispatch(new CancelPluginReviewCommand($this->review->plugin_id, $this->review->id));

        $this->asActor($this->agent, function () use ($run): void {
            JournalServer::tool(ReadPluginCheckTool::class, $run)->assertHasErrors();
            JournalServer::tool(IndexPluginFilesTool::class, $run)->assertHasErrors();
        });
    }

    #[WritesRecords('more checked files than a page holds, which are reported by a checker')]
    public function test_it_reads_only_the_requested_page_of_paths_and_counts_matches_separately(): void
    {
        $files = array_map(static fn (int $number): string => "src/F{$number}.php", range(1, 502));
        $this->run->forceFill(['coverage' => ['files' => [...$files, 'tests/Example.php']]])->saveQuietly();
        $run = [
            'plugin' => $this->run->plugin_id,
            'run' => $this->run->id,
        ];

        $list = function () use ($run): void {
            $this->asActor($this->agent, static function () use ($run): void {
                JournalServer::tool(IndexPluginFilesTool::class, $run)->assertHasNoErrors()
                    ->assertSee('src/F1.php')
                    ->assertSee('src/F500.php')
                    ->assertSee('"total":503');
                JournalServer::tool(IndexPluginFilesTool::class, [...$run, 'page' => 2])->assertHasNoErrors()
                    ->assertSee('"items":["src/F501.php","src/F502.php","tests/Example.php"]');
                JournalServer::tool(IndexPluginFilesTool::class, [...$run, 'page' => 2, 'folder' => 'src/'])
                    ->assertHasNoErrors()
                    ->assertSee('"items":["src/F501.php","src/F502.php"]')
                    ->assertSee('"total":502');
            });
        };
        $queries = $this->queriesOn('plugin_check_runs', $list);
        $slices = array_filter($queries, static fn (string $sql): bool => str_contains($sql, 'jsonb_path_query_array'));

        $this->assertCount(2, $slices, implode("\n", $queries));
        $this->assertStringNotContainsString('select * from "plugin_check_runs"', implode("\n", $queries));
        $this->assertStringContainsString('limit 500 offset 500', implode("\n", $queries));
    }
}
