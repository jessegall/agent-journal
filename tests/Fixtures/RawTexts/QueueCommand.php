<?php

declare(strict_types=1);

namespace Tests\Fixtures\RawTexts;

use Illuminate\Console\Command;

/**
 * An artisan command, whose description only a developer reads.
 */
final class QueueCommand extends Command
{
    protected $description = 'Queue the build of the image of every provider';
}
