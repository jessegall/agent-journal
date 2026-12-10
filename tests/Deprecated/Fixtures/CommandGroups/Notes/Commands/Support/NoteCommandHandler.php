<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandGroups\Notes\Commands\Support;

use App\Deprecated\Bus\Contracts\CommandHandler;

/**
 * The base every handler of the notes subject extends.
 */
abstract readonly class NoteCommandHandler implements CommandHandler {}
