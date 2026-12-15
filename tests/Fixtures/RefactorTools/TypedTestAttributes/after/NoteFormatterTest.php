<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\TypedTestAttributes;

use App\Engine\Testing\Attributes\Tests;

/**
 * The test of a class of no subject's type.
 */
#[Tests(NoteFormatter::class)]
final class NoteFormatterTest {}
