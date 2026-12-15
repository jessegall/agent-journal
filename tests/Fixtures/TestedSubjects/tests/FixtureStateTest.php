<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestedSubjects\tests;

use App\Engine\Testing\Attributes\StateTest;
use Tests\Fixtures\TestedSubjects\src\States\FixtureState;

/**
 * The test that names the state with the attribute of its type.
 */
#[StateTest(FixtureState::class)]
final class FixtureStateTest {}
