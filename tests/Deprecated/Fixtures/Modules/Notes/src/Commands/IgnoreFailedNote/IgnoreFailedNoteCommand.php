<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\IgnoreFailedNote;

use App\Deprecated\Bus\Command;

/**
 * @extends Command<int>
 */
final readonly class IgnoreFailedNoteCommand extends Command
{
    public function __construct(public string $text) {}
}
