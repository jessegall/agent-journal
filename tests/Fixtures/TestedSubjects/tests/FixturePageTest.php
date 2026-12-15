<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestedSubjects\tests;

use App\Engine\Testing\Attributes\Tests;
use Tests\Fixtures\TestedSubjects\src\Http\Pages\FixturePage;

/**
 * The test that names the page with the general attribute instead of #[PageTest].
 */
#[Tests(FixturePage::class)]
final class FixturePageTest {}
