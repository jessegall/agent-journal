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

#[TestSubject(IndexPluginFilesTool::class)]
final class IndexPluginFilesToolTest extends PluginPageTestCase
{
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
}
