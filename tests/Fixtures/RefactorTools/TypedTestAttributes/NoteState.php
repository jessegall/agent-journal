<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\TypedTestAttributes;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\States\Attributes\State;

/**
 * A state a test names with the general attribute.
 */
#[State(Actor::class, 'notes.state')]
final class NoteState {}
