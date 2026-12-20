<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestNames;

use Domain\Tasks\Http\Pages\TaskShowPage;
use Tests\Support\Attributes\Tests;

/**
 * Named for something other than the page it tests.
 */
#[Tests(TaskShowPage::class)]
final class PostMessageTest {}
