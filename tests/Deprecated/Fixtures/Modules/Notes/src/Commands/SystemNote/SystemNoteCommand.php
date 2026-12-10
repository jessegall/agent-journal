<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\SystemNote;

use App\Deprecated\Bus\Command;

/**
 * @extends Command<int>
 */
final readonly class SystemNoteCommand extends Command
{
    public function __construct(public string $text) {}
}
