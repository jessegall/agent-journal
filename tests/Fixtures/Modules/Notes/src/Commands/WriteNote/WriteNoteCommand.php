<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\WriteNote;

use App\Deprecated\Bus\Command;

/**
 * @extends Command<int>
 */
final readonly class WriteNoteCommand extends Command
{
    public function __construct(public string $text) {}
}
