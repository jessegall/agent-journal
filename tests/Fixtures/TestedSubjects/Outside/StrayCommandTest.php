<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestedSubjects\Outside;

use App\Engine\Testing\Attributes\CommandTest;
use Tests\Fixtures\TestedSubjects\src\Commands\StrayCommand;

/**
 * The test of a domain's command that sits outside the domain's tests folder.
 */
#[CommandTest(StrayCommand::class)]
final class StrayCommandTest {}
