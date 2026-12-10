<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\CopyLimitNote;

use App\Deprecated\Bus\Command;

/**
 * Writes its text through a nested LimitNote, so the nested command's limit decides.
 *
 * @extends Command<int>
 */
final readonly class CopyLimitNoteCommand extends Command
{
    public function __construct(public string $text) {}
}
