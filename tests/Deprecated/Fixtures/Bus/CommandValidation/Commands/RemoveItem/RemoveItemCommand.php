<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\RemoveItem;

use App\Deprecated\Bus\Command;

/**
 * @extends Command<mixed>
 */
final readonly class RemoveItemCommand extends Command
{
    public function __construct() {}
}
