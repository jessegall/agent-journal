<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\TestNamesAfterSubjects;

use App\Engine\Reflection\Reflector;
use Tests\Support\Attributes\TestSubject;

/**
 * Named after the class it proves.
 */
#[TestSubject(Reflector::class)]
final class ReflectorTest {}
