<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\TestNamesAfterSubjects;

use App\Engine\Reflection\Reflector;
use Tests\Support\Attributes\TestSubject;

/**
 * Named for its topic instead of the class it proves.
 */
#[TestSubject(Reflector::class)]
final class OrderedDispatchTest {}
