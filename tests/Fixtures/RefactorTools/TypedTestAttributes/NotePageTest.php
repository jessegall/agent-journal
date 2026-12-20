<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\TypedTestAttributes;

use Tests\Support\Attributes\EngineTest;

/**
 * The test of the page.
 */
#[EngineTest(NotePage::class)]
final class NotePageTest {}
