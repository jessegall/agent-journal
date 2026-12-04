<?php

declare(strict_types=1);

namespace Tests\Fixtures\RecordIdentities;

use App\Bus\Command;

/**
 * @extends Command<void>
 */
final readonly class SplitRecordCommand extends Command
{
    public function __construct(public string $sourceType, public string $sourceId) {}
}
