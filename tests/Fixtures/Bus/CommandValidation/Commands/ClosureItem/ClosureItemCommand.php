<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\ClosureItem;

use App\Deprecated\Bus\Command;

/**
 * @extends Command<mixed>
 */
final readonly class ClosureItemCommand extends Command
{
    public function __construct(public \Closure $callback) {}
}
