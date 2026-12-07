<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\CopyNote;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Command;
use Tests\Fixtures\Modules\Notes\Policies\NoteWorkPolicy;

/**
 * @extends Command<int>
 */
#[HandledBy(CopyNoteHandler::class)]
#[Authorize(NoteWorkPolicy::class, AccessType::Create)]
final readonly class CopyNoteCommand extends Command
{
    public function __construct(public string $text) {}
}
