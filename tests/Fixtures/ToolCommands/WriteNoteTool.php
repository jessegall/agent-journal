<?php

declare(strict_types=1);

namespace Tests\Fixtures\ToolCommands;

use App\Engine\Drivers\Attributes\ToolUse;
use App\Engine\Drivers\Enums\ToolType;
use App\Mcp\JournalTool;

#[ToolUse(ToolType::Write)]
final class WriteNoteTool extends JournalTool {}
