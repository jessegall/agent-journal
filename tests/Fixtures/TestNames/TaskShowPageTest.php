<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestNames;

use Domain\Tasks\Http\Pages\TaskShowPage;
use App\Engine\Testing\Attributes\Tests;

/**
 * Named after the page it tests.
 */
#[Tests(TaskShowPage::class)]
final class TaskShowPageTest {}
