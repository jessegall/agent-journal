<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestedSubjects\tests;

use Tests\Fixtures\TestedSubjects\src\States\FixtureState;
use Tests\Support\Attributes\TestSubject;

/**
 * The test that names the state as its subject.
 */
#[TestSubject(FixtureState::class)]
final class FixtureStateTest {}
