<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Pages\ActionMarkRegistry;
use App\Http\Pages\Enums\MarkMoment;
use App\Mcp\ToolIndex;
use App\Mcp\Tools\StartProcessTool;

#[EngineTest(ActionMarkRegistry::class)]
final class ActionMarkRegistryTest extends EngineTestCase
{
    public function test_every_enabled_tool_has_exactly_one_action(): void
    {
        $tools = $this->app->make(ToolIndex::class)->classes();
        $actions = $this->app->make(ActionMarkRegistry::class)->actions();

        $this->assertSame($tools, array_keys($actions));
    }

    public function test_a_task_request_reads_in_the_words_of_tasks(): void
    {
        $action = $this->app->make(ActionMarkRegistry::class)->actionOf('mcp__journal__tasks_create')->get();

        $this->assertSame(MarkMoment::Request, $action->moment());
        $this->assertSame(__('tasks.mark.request'), $action->preview()->title);
    }

    public function test_asking_a_question_shows_its_card_and_no_request_line(): void
    {
        $action = $this->app->make(ActionMarkRegistry::class)->actionOf('mcp__journal__questions_create')->get();

        $this->assertSame(MarkMoment::Record, $action->moment());
    }

    public function test_starting_a_process_shows_its_process_and_an_unknown_tool_has_no_action(): void
    {
        $registry = $this->app->make(ActionMarkRegistry::class);

        $this->assertSame(MarkMoment::Process, $registry->actions()[StartProcessTool::class]->moment());
        $this->assertTrue($registry->actionOf('mcp__journal__no_such_tool')->isEmpty());
        $this->assertTrue($registry->actionOf('Read')->isEmpty());
    }
}
