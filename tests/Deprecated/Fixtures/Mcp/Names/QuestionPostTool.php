<?php

declare(strict_types=1);

namespace Tests\Fixtures\Mcp\Names;

use App\Deprecated\Mcp\Tools\JournalWriteTool;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('questions_ask')]
abstract class QuestionPostTool extends JournalWriteTool {}
