<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Core\Agents\Mcp\Tools\ReadOverviewTool;
use Domain\Core\Agents\States\ReadOverviewState;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadOverviewState::class)]
final class ReadOverviewStateTest extends EngineTestCase
{
    #[DataProvider('tools')]
    public function test_only_the_overview_itself_lets_the_agent_go_on(string $tool, bool $isFinished): void
    {
        $state = $this->app->make(ReadOverviewState::class);

        $state->onToolFinished(new HookCall(
            'PostToolUse',
            [],
            ToolType::Journal,
            toolName: new Some("mcp__journal__{$tool}"),
            shellCall: None::create(),
            toolSummary: None::create(),
        ));

        $this->assertSame($isFinished, $state->isFinished());
    }

    public function test_an_overview_that_failed_does_not_count_as_read(): void
    {
        $state = $this->app->make(ReadOverviewState::class);
        $toolName = new Some('mcp__journal__'.ReadOverviewTool::NAME);

        $state->onToolFinished(
            new HookCall('PostToolUseFailure', [], ToolType::Journal, toolName: $toolName, isFailedTool: true),
        );

        $this->assertFalse($state->isFinished());
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function tools(): iterable
    {
        yield 'the overview' => [ReadOverviewTool::NAME, true];
        yield 'the memories, which hold a part of it' => ['memories_index', false];
        yield 'a message' => ['messages_create', false];
    }
}
