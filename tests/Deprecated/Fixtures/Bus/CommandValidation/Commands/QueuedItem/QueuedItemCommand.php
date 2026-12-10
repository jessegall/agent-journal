<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\QueuedItem;

use App\Deprecated\Bus\Command;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * @extends Command<mixed>
 */
final readonly class QueuedItemCommand extends Command implements ShouldQueue
{
    public function __construct() {}
}
