<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\TypedTestAttributes;

use Tests\Support\Attributes\CommandTest;

/**
 * The test of the command.
 */
#[CommandTest(NoteCommand::class)]
final class NoteCommandTest {}
