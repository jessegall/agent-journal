<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\OpenItem;

use App\Deprecated\Bus\Command;

/**
 * A command on the base that is readonly but not final, so the registry refuses it.
 *
 * @extends Command<mixed>
 */
readonly class OpenItemCommand extends Command
{
    public function __construct() {}
}
