<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\SingletonItem;

use App\Deprecated\Bus\Command;

/**
 * @extends Command<mixed>
 */
final readonly class SingletonItemCommand extends Command
{
    public function __construct() {}
}
