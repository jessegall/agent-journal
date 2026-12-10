<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\PinNote;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\NeedsOneSnapshot;
use App\Bus\Command;
use Tests\Fixtures\Modules\Notes\Policies\NoteWorkPolicy;

/**
 * This fixture reports the isolation chosen for a snapshot command.
 *
 * @extends Command<string>
 */
#[NeedsOneSnapshot]
#[Authorize(NoteWorkPolicy::class, AccessType::Update)]
final readonly class PinNoteCommand extends Command
{
    public function __construct(public int $recordId) {}
}
