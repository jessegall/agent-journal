<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Mcp\JournalTool;

/**
 * A tool of the bookends domain that only works with boxes.
 */
#[RequiresOptionalDomain(TestDomain::class)]
final class BoxedBookendTool extends JournalTool {}
