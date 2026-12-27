<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestedSubjects\Outside;

use Tests\Support\Attributes\TestSubject;
use Tests\Fixtures\TestedSubjects\src\Commands\StrayCommand;

/**
 * The test of a domain's command that sits outside the domain's tests folder.
 */
#[TestSubject(StrayCommand::class)]
final class StrayCommandTest {}
