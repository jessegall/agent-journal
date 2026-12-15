<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestedSubjects\src\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\States\Attributes\State;

/**
 * A state of the fixture domain.
 */
#[State(Actor::class, 'fixture.state')]
final class FixtureState {}
