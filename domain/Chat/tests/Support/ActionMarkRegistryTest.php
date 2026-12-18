<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Pages\Enums\MarkStep;
use App\Mcp\ToolIndex;
use App\Mcp\Tools\StartProcessTool;
use Domain\Chat\Support\ActionMarkRegistry;

#[Tests(ActionMarkRegistry::class)]
final class ActionMarkRegistryTest extends EngineTestCase
{
    public function test_every_enabled_tool_has_exactly_one_action(): void
    {
        $tools = array_keys($this->app->make(ToolIndex::class)->owners());
        $actions = $this->app->make(ActionMarkRegistry::class)->actions();

        $this->assertSame($tools, array_keys($actions));
    }

    public function test_a_task_request_reads_in_the_words_of_tasks(): void
    {
        $action = $this->app->make(ActionMarkRegistry::class)->actionOf('mcp__journal__tasks_create')->get();

        $this->assertSame(MarkStep::Request, $action->when);
        $this->assertSame(__('tasks.mark.request'), $action->line->title);
    }

    public function test_asking_a_question_shows_its_card_and_no_request_line(): void
    {
        $action = $this->app->make(ActionMarkRegistry::class)->actionOf('mcp__journal__questions_create')->get();

        $this->assertSame(MarkStep::Record, $action->when);
    }

    public function test_starting_a_process_shows_its_process_and_an_unknown_tool_has_no_action(): void
    {
        $registry = $this->app->make(ActionMarkRegistry::class);

        $this->assertSame(MarkStep::Process, $registry->actions()[StartProcessTool::class]->when);
        $this->assertTrue($registry->actionOf('mcp__journal__no_such_tool')->isEmpty());
        $this->assertTrue($registry->actionOf('Read')->isEmpty());
    }
}
