<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClassTerm;

use App\Engine\Bus\Command;

/**
 * A command.
 *
 * @extends Command<null>
 */
final readonly class CreateShelfCommand extends Command {}
