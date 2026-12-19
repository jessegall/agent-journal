<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\WriteNote;

use App\Engine\Bus\Command;

/**
 * @extends Command<int>
 */
final readonly class WriteNoteCommand extends Command
{
    public function __construct(public string $text) {}
}
