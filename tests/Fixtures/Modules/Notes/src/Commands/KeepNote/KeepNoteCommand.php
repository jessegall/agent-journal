<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\KeepNote;

use App\Deprecated\Bus\Attributes\Commands\RequiresRequestKey;
use App\Deprecated\Bus\Command;

/**
 * A write that runs only under a request key, its receipt kept 31 days and its key refused until 365.
 *
 * @extends Command<int>
 */
#[RequiresRequestKey(retentionDays: 31, refusalDays: 365)]
final readonly class KeepNoteCommand extends Command
{
    public function __construct(public string $text) {}
}
