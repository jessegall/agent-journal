<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\TypedTestAttributes;

use App\Engine\Testing\Attributes\StateTest;

/**
 * The test of the state.
 */
#[StateTest(NoteState::class)]
final class NoteStateTest {}
