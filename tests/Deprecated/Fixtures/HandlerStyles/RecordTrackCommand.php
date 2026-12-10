<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerStyles;

use App\Bus\Command;

/**
 * @extends Command<string>
 */
final readonly class RecordTrackCommand extends Command
{
    public function __construct(public string $source) {}
}
