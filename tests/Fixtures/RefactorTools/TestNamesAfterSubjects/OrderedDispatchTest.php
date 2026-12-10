<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\TestNamesAfterSubjects;

use App\Engine\Reflection\Reflector;
use App\Engine\Testing\Attributes\EngineTest;

/**
 * Named for its topic instead of the class it proves.
 */
#[EngineTest(Reflector::class)]
final class OrderedDispatchTest {}
