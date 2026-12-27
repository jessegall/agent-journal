<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestNames;

use App\Engine\Reflection\Reflector;
use Tests\Support\Attributes\TestSubject;

/**
 * Takes its own words because the plain name is taken.
 */
#[TestSubject(Reflector::class)]
final class ReflectorPropertiesTest {}
