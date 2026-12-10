<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestedSubjects\tests;

use App\Engine\Testing\Attributes\Tests;
use Tests\Fixtures\TestedSubjects\src\Commands\CoveredCommand;

/**
 * The test that names the covered command.
 */
#[Tests(CoveredCommand::class)]
final class CoveredCommandTest {}
