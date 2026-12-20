<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ToolMark;
use Domain\Chat\Enums\MarkStep;
use Domain\Projects\Mcp\Tools\FolderReadTool;
use Domain\Projects\Mcp\Tools\FolderWriteTool;
use Override;

/**
 * The line in a chat of a file an agent read or wrote in the folder on the user's machine.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final class FolderFileMark extends ToolMark
{
    #[Override]
    public function key(): string
    {
        return 'projects.folder_file';
    }

    #[Override]
    public function line(): string
    {
        return __('projects.marks.folder_file');
    }

    #[Override]
    public function icon(): Icon
    {
        return Icon::File;
    }

    #[Override]
    public function tools(): array
    {
        return [FolderReadTool::class, FolderWriteTool::class];
    }

    #[Override]
    public function step(): MarkStep
    {
        return MarkStep::Request;
    }
}
