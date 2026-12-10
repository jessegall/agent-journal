<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandResultTypes\Commands\Find;

use App\Deprecated\Bus\Command;

/**
 * Finds a note: a result that holds null beside the value is refused.
 *
 * @extends Command<string|null>
 */
final readonly class FindNoteCommand extends Command
{
    public function __construct(public string $id) {}
}
