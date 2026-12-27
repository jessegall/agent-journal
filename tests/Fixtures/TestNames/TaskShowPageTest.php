<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestNames;

use Domain\Tasks\Http\Pages\TaskShowPage;
use Tests\Support\Attributes\TestSubject;

/**
 * Named after the page it tests.
 */
#[TestSubject(TaskShowPage::class)]
final class TaskShowPageTest {}
