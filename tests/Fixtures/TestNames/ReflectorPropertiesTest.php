<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestNames;

use App\Engine\Reflection\Reflector;
use App\Engine\Testing\Attributes\EngineTest;

/**
 * Takes its own words because the plain name is taken.
 */
#[EngineTest(Reflector::class)]
final class ReflectorPropertiesTest {}
