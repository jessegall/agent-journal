<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestNames;

use Domain\Tasks\Http\Pages\TaskShowPage;
use Tests\Support\Attributes\TestSubject;

/**
 * Named for something other than the page it tests.
 */
#[TestSubject(TaskShowPage::class)]
final class PostMessageTest {}
