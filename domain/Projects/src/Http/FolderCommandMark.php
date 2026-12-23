<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ToolMark;
use Domain\Chat\Enums\MarkStep;
use Domain\Projects\Mcp\Tools\FolderResultTool;
use Domain\Projects\Mcp\Tools\FolderRunTool;
use Domain\Projects\Mcp\Tools\FolderStopTool;
use Override;

/**
 * The line in a chat of a command an agent ran in the folder on the user's machine.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final class FolderCommandMark extends ToolMark
{
    #[Override]
    public function key(): string
    {
        return 'projects.folder_command';
    }

    #[Override]
    public function line(): string
    {
        return __('projects.marks.folder_command');
    }

    #[Override]
    public function icon(): Icon
    {
        return Icon::Terminal;
    }

    #[Override]
    public function tools(): array
    {
        return [FolderRunTool::class, FolderResultTool::class, FolderStopTool::class];
    }

    #[Override]
    public function step(): MarkStep
    {
        return MarkStep::Request;
    }
}
