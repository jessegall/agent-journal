<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Mcp\JournalServer;
use Domain\Plugins\Commands\CancelPluginReview\CancelPluginReviewCommand;
use Domain\Plugins\Enums\ReviewState;
use Domain\Plugins\Mcp\Tools\GivePluginReviewTool;
use Domain\Plugins\Mcp\Tools\IndexPluginFilesTool;
use Domain\Plugins\Mcp\Tools\ReadPluginCheckTool;
use Domain\Plugins\Mcp\Tools\ReadPluginFileTool;
use Domain\Plugins\Models\PluginReview;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\SeedsReviews;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\Tests;
use Tests\Support\Attributes\ToolTest;

#[ToolTest(GivePluginReviewTool::class)]
#[Tests(IndexPluginFilesTool::class)]
#[Tests(ReadPluginFileTool::class)]
final class PluginReviewToolsTest extends PluginPageTestCase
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

    public function test_the_agent_reads_the_check_and_the_files_it_read_and_no_other(): void
    {
        $this->containerReads(base64_encode(self::CODE));

        $this->asActor($this->agent, function (): void {
            JournalServer::tool(ReadPluginCheckTool::class, $this->named())->assertHasNoErrors()->assertSee('inline-note');

            JournalServer::tool(IndexPluginFilesTool::class, $this->named())
                ->assertHasNoErrors()
                ->assertSee('src/Basket.php')
                ->assertSee('"total":2');

            JournalServer::tool(IndexPluginFilesTool::class, $this->named(['folder' => 'tests']))->assertSee('"total":0');

            JournalServer::tool(ReadPluginFileTool::class, $this->named([
                'path' => 'src/Order.php',
                'line' => 8,
            ]))
                ->assertHasNoErrors()
                ->assertSee("8\t        return \$this->isPaid")
                ->assertDontSee('final class Order');

            JournalServer::tool(ReadPluginFileTool::class, $this->named(['path' => '.env']))->assertHasErrors();
        });
    }

    public function test_the_agent_gives_its_result_and_nobody_else_can(): void
    {
        $this->asActor($this->newActor(), fn () => JournalServer::tool(GivePluginReviewTool::class, $this->givenResult())
            ->assertHasErrors());

        $this->asActor($this->agent, function (): void {
            JournalServer::tool(GivePluginReviewTool::class, $this->givenResult())->assertHasNoErrors();

            JournalServer::tool(GivePluginReviewTool::class, $this->givenResult())
                ->assertHasErrors([__('plugins.refused.review_given')]);
        });

        $given = $this->storedReview($this->review->id);

        $this->assertSame(ReviewState::Given, $given->state);
        $this->assertSame(8, $given->remarks->toCollection()->sole()->line);
    }

    public function test_the_agent_of_a_cancelled_review_reads_nothing_any_more(): void
    {
        $this->dispatch(new CancelPluginReviewCommand($this->review->plugin_id, $this->review->id));

        $this->asActor($this->agent, function (): void {
            JournalServer::tool(ReadPluginCheckTool::class, $this->named())->assertHasErrors();
            JournalServer::tool(IndexPluginFilesTool::class, $this->named())->assertHasErrors();
            JournalServer::tool(ReadPluginFileTool::class, $this->named(['path' => 'src/Order.php']))->assertHasErrors();

            JournalServer::tool(GivePluginReviewTool::class, $this->givenResult())
                ->assertHasErrors([__('plugins.refused.review_cancelled')]);
        });
    }

    /**
     * The arguments that name the check, with more of them.
     *
     * @param  array<string, mixed>  $more
     * @return array<string, mixed>
     */
    private function named(array $more = []): array
    {
        return [
            'plugin' => $this->run->plugin_id,
            'run' => $this->run->id,
            ...$more,
        ];
    }

    /**
     * The arguments of a result with one remark.
     *
     * @return array<string, mixed>
     */
    private function givenResult(): array
    {
        return [
            'plugin' => $this->review->plugin_id,
            'review' => $this->review->id,
            'summary' => 'One cause.',
            'remarks' => [[
                'path' => 'src/Order.php',
                'line' => 8,
                'text' => 'This loop asks the database each time.',
                'weight' => 'high',
            ]],
        ];
    }
}
