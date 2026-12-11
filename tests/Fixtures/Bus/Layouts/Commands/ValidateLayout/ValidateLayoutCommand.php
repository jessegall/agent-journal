<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Layouts\Commands\ValidateLayout;

use App\Deprecated\Bus\Command;

/**
 * A command of the layout fixture: a pair in the final Commands layout.
 *
 * @extends Command<mixed>
 */
final readonly class ValidateLayoutCommand extends Command
{
    public function __construct() {}
}
