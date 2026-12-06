<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks;

use App\Agents\Contracts\HookInput;
use App\Agents\Dtos\CommandSegment;
use App\Agents\Inputs\ContextCompacted;
use App\Agents\Inputs\Dtos\FileChange;
use App\Agents\Inputs\Dtos\FileChangeList;
use App\Agents\Inputs\FileEditRequested;
use App\Agents\Inputs\PromptSubmitted;
use App\Agents\Inputs\SessionEnded;
use App\Agents\Inputs\SessionStarted;
use App\Agents\Inputs\ShellCommandRequested;
use App\Agents\Inputs\StopRequested;
use App\Agents\Inputs\ToolFinished;
use App\Agents\Inputs\ToolRequested;
use App\Drivers\Claude\Enums\ClaudeTool;
use App\Drivers\Hooks\Enums\ContextStartType;
use App\Drivers\Hooks\Enums\ToolOutcome;
use App\Drivers\Inputs\Dtos\CompactionDetail;
use App\Drivers\Inputs\Dtos\PromptDetail;
use App\Drivers\Inputs\Dtos\SessionEndDetail;
use App\Drivers\Inputs\Data\SessionStartDetail;
use App\Drivers\Inputs\Dtos\StopDetail;
use App\Processes\Dtos\ShellCommand;
use App\Processes\Enums\ShellDialect;
use App\Sessions\Enums\SessionEndReason;
use App\Shell\Enums\ParseOutcome;
use App\Shell\Enums\ShellEffect;
use App\Shell\Enums\ShellType;
use App\Support\Files\Enums\FileOperation;
use App\Support\Inputs\Data\DriverToolInput;
use App\Support\Inputs\Data\HookIdentity;
use App\Support\Inputs\Data\ToolResult;

/**
 * One input of every hook, for tests that must cover them all.
 */
final class HookInputCatalogue
{
    /**
     * The hooks, each by the name of its input in all().
     */
    public const array HOOKS = [
        'session start',
        'prompt',
        'shell command',
        'file edit',
        'tool requested',
        'stop',
        'compaction',
        'tool finished',
        'session end',
    ];

    /**
     * Every hook as a PHPUnit data set named for it. A data set holds only the hook's name: its input is built in
     * the test with of(), as some inputs build Data, which needs the booted app a data provider runs before.
     *
     * @return iterable<string, array{string}>
     */
    public static function dataSets(): iterable
    {
        foreach (self::HOOKS as $hook) {
            yield $hook => [$hook];
        }
    }

    /**
     * The input of the hook of this name.
     */
    public static function of(string $hook): HookInput
    {
        return self::all()[$hook];
    }

    /**
     * @return array<string, HookInput>
     */
    public static function all(): array
    {
        $hook = new HookIdentity('01jd8x0g9m3qz6v4k2t7r5w1ca', '01jd8x0g9m3qz6v4k2t7r5w1cb', 'hook-1', 'digest');

        return [
            'session start' => new SessionStarted(
                $hook,
                new SessionStartDetail('vendor-1', ContextStartType::Start, null),
            ),
            'prompt' => new PromptSubmitted($hook, new PromptDetail('prompt-1', 'Build the plan.', 'prompt-1')),
            'shell command' => new ShellCommandRequested(
                $hook,
                new ShellCommand(
                    'composer test',
                    ShellDialect::Bash,
                    ParseOutcome::Complete,
                    [new CommandSegment('composer', ['test'], ShellEffect::ChangesFiles, ShellType::Verification, false)],
                ),
                '/',
            ),
            'file edit' => new FileEditRequested(
                $hook,
                new FileChangeList([new FileChange('app/Domains/Contracts/Domain.php', FileOperation::Edit)]),
            ),
            'tool requested' => new ToolRequested(
                $hook,
                ClaudeTool::Read->operation(new DriverToolInput(['file_path' => 'app/Models/Task.php'])),
            ),
            'stop' => new StopRequested($hook, new StopDetail('turn-1', false, '')),
            'compaction' => new ContextCompacted($hook, new CompactionDetail('compaction-1')),
            'tool finished' => new ToolFinished(
                $hook,
                new ToolResult('Bash', ToolOutcome::Succeeded, new DriverToolInput(['command' => 'ls'])),
            ),
            'session end' => new SessionEnded($hook, new SessionEndDetail(SessionEndReason::Exit)),
        ];
    }
}
