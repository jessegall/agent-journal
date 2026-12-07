<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\SystemNote;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Command;
use Tests\Fixtures\Modules\Notes\Policies\NoteWorkPolicy;

/**
 * @extends Command<int>
 */
#[HandledBy(SystemNoteHandler::class)]
#[Authorize(NoteWorkPolicy::class, AccessType::Edit)]
final readonly class SystemNoteCommand extends Command
{
    public function __construct(public string $text) {}
}
