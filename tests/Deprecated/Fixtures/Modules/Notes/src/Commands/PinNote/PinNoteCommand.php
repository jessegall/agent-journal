<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\PinNote;

use App\Bus\Attributes\NeedsOneSnapshot;
use App\Bus\Command;

/**
 * This fixture reports the isolation chosen for a snapshot command.
 *
 * @extends Command<string>
 */
#[NeedsOneSnapshot]
final readonly class PinNoteCommand extends Command
{
    public function __construct(public int $recordId) {}
}
