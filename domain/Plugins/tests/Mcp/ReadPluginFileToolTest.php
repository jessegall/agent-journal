<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Mcp\JournalServer;
use Domain\Plugins\Commands\CancelPluginReview\CancelPluginReviewCommand;
use Domain\Plugins\Mcp\Tools\ReadPluginFileTool;
use Domain\Plugins\Models\PluginReview;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\SeedsReviews;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(ReadPluginFileTool::class)]
final class ReadPluginFileToolTest extends PluginPageTestCase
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

    public function test_the_agent_of_a_review_reads_a_file_the_check_read_and_no_other(): void
    {
        $this->containerReads(base64_encode(self::CODE));

        $this->asActor($this->agent, function (): void {
            JournalServer::tool(ReadPluginFileTool::class, $this->fileNamed('src/Order.php', 8))
                ->assertHasNoErrors()
                ->assertSee("8\t        return \$this->isPaid")
                ->assertDontSee('final class Order');

            JournalServer::tool(ReadPluginFileTool::class, $this->fileNamed('.env'))->assertHasErrors();
        });
    }

    public function test_the_agent_of_a_cancelled_review_reads_no_file_any_more(): void
    {
        $this->dispatch(new CancelPluginReviewCommand($this->review->plugin_id, $this->review->id));

        $this->asActor($this->agent, fn () => JournalServer::tool(
            ReadPluginFileTool::class,
            $this->fileNamed('src/Order.php'),
        )->assertHasErrors());
    }

    /**
     * The arguments that name a file of the check, from the line on.
     *
     * @param  string  $path
     * @param  int  $line
     * @return array<string, mixed>
     */
    private function fileNamed(string $path, int $line = 1): array
    {
        return [
            'plugin' => $this->run->plugin_id,
            'run' => $this->run->id,
            'path' => $path,
            'line' => $line,
        ];
    }
}
