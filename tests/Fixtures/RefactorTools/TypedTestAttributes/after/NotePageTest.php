<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\TypedTestAttributes;

use App\Engine\Testing\Attributes\PageTest;

/**
 * The test of the page.
 */
#[PageTest(NotePage::class)]
final class NotePageTest {}
