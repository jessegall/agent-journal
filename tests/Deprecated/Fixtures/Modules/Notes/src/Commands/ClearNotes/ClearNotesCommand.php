<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\ClearNotes;

use App\Deprecated\Bus\Command;

/**
 * @extends Command<null>
 */
final readonly class ClearNotesCommand extends Command
{
    public function __construct() {}
}
