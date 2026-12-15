<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\TypedTestAttributes;

use App\Engine\Testing\Attributes\Tests;

/**
 * The test of the command.
 */
#[Tests(NoteCommand::class)]
final class NoteCommandTest {}
