<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\CopyNote;

use App\Deprecated\Bus\Command;

/**
 * @extends Command<int>
 */
final readonly class CopyNoteCommand extends Command
{
    public function __construct(public string $text) {}
}
