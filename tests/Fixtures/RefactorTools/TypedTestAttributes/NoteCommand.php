<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\TypedTestAttributes;

use App\Engine\Bus\Command;

/**
 * A command a test names with the general attribute.
 */
final readonly class NoteCommand extends Command {}
