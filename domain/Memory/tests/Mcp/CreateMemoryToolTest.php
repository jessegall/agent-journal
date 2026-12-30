<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Mcp;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Mcp\JournalServer;
use Domain\Memory\Mcp\Tools\CreateMemoryTool;
use Domain\Memory\States\MemoryRootState;
use Domain\Memory\Tests\Support\SeedsMemories;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateMemoryTool::class)]
final class CreateMemoryToolTest extends EngineTestCase
{
    use SeedsMemories;

    private const string TEXT = 'Run only the domain tests.';

    public function test_a_memory_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreateMemoryTool::class, [
            'text' => self::TEXT,
            'weight' => 9,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('memories', [
            'text' => self::TEXT,
            'status' => 'active',
        ]);
    }

    public function test_a_memory_can_be_permanent_from_the_start(): void
    {
        $this->actor();

        JournalServer::tool(CreateMemoryTool::class, [
            'text' => self::TEXT,
            'weight' => 9,
            'permanent' => true,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('memories', [
            'text' => self::TEXT,
            'status' => 'permanent',
        ]);
    }

    public function test_the_tenth_permanent_memory_gives_no_review_line(): void
    {
        $this->actor();

        $this->savePermanentThroughTool(9);

        JournalServer::tool(CreateMemoryTool::class, [
            'text' => self::TEXT,
            'weight' => 9,
            'permanent' => true,
        ])->assertHasNoErrors()->assertDontSee($this->reviewLine(10));
    }

    public function test_the_eleventh_permanent_memory_asks_to_go_through_them(): void
    {
        $this->actor();

        $this->savePermanentThroughTool(10);

        JournalServer::tool(CreateMemoryTool::class, [
            'text' => self::TEXT,
            'weight' => 9,
            'permanent' => true,
        ])->assertHasNoErrors()->assertSee($this->reviewLine(11));
    }

    public function test_a_memory_that_is_not_permanent_gives_no_review_line_however_many_are_kept(): void
    {
        $this->actor();

        $this->savePermanentThroughTool(11);

        JournalServer::tool(CreateMemoryTool::class, [
            'text' => self::TEXT,
            'weight' => 9,
        ])->assertHasNoErrors()->assertDontSee($this->reviewLine(11));
    }

    public function test_another_number_in_the_settings_moves_the_review_line(): void
    {
        $this->actor();
        $this->dispatch(new UpdateSettingCommand(MemoryRootState::PERMANENT_REVIEW_FROM, 3));
        $this->savePermanentThroughTool(2);

        JournalServer::tool(CreateMemoryTool::class, [
            'text' => self::TEXT,
            'weight' => 9,
            'permanent' => true,
        ])->assertHasNoErrors()->assertDontSee($this->reviewLine(3));

        JournalServer::tool(CreateMemoryTool::class, [
            'text' => self::TEXT,
            'weight' => 9,
            'permanent' => true,
        ])->assertHasNoErrors()->assertSee($this->reviewLine(4));
    }
}
