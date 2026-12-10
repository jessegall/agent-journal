<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\UserNote;

use App\Deprecated\Bus\Command;

/**
 * @extends Command<int>
 */
final readonly class UserNoteCommand extends Command
{
    public function __construct(public string $text) {}
}
