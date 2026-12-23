<?php

declare(strict_types=1);

namespace Domain\Projects\Mcp\Tools;

use App\Mcp\JournalTool;
use Domain\Projects\Mcp\Tools\Concerns\RegistersForFolderAgents;

/**
 * A tool for the folder on the user's machine, which only an agent that works in one has.
 */
abstract class FolderTool extends JournalTool
{
    use RegistersForFolderAgents;
}
