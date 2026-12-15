<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestedSubjects\tests;

use App\Engine\Testing\Attributes\CommandTest;
use Tests\Fixtures\TestedSubjects\src\Commands\CoveredCommand;

/**
 * The test that names the covered command with the attribute of its type.
 */
#[CommandTest(CoveredCommand::class)]
final class CoveredCommandTest {}
