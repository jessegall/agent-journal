<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Shell\Models\Support\ShapeClassificationSchemaBuilder;
use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use App\Mcp\Tools\LearnShellClassificationTool;

#[ToolTest(LearnShellClassificationTool::class)]
final class LearnShellClassificationToolTest extends EngineTestCase
{
    private const string SAMPLE_SHAPE = 'zork --fast <path>';

    public function test_a_command_the_journal_could_not_classify_is_classified_by_its_shape(): void
    {
        $this->actor();

        $this->app->make(ShapeClassificationSchemaBuilder::class)->rebuild();

        JournalServer::tool(LearnShellClassificationTool::class, [
            'segment' => 'zork --fast build/out',
            'actions' => [
                'read',
                'build',
            ],
        ])
            ->assertHasNoErrors();

        $this->assertDatabaseHas('shell_dynamic_learned_classifications', [
            'shape' => self::SAMPLE_SHAPE,
            'program' => 'zork',
            'actions' => 'read,build',
        ]);
    }

    public function test_a_command_that_does_nothing_special_is_classified_with_no_actions(): void
    {
        $this->actor();

        $this->app->make(ShapeClassificationSchemaBuilder::class)->rebuild();

        JournalServer::tool(LearnShellClassificationTool::class, [
            'segment' => 'zork --version',
            'actions' => [],
        ])
            ->assertHasNoErrors();

        $this->assertDatabaseHas('shell_dynamic_learned_classifications', [
            'program' => 'zork',
            'actions' => '',
        ]);
    }
}
