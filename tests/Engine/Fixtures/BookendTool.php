<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Mcp\JournalTool;
use Laravel\Mcp\Server\Attributes\Name;

/**
 * A tool of the bookends domain.
 */
#[Name('bookends_create')]
final class BookendTool extends JournalTool {}
