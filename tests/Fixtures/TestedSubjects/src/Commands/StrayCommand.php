<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestedSubjects\src\Commands;

use App\Engine\Bus\Command;

/**
 * A command of the fixture domain whose test sits outside the domain.
 */
final readonly class StrayCommand extends Command {}
