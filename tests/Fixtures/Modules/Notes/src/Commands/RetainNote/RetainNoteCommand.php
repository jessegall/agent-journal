<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\RetainNote;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Bus\Command;
use Tests\Fixtures\Modules\Notes\Policies\NoteWorkPolicy;

/**
 * A write whose request key belongs to its actor across sessions: answered for 30 days, refused for good after.
 *
 * @extends Command<int>
 */
#[HandledBy(RetainNoteHandler::class)]
#[RetainedActorRequestKey]
#[Authorize(NoteWorkPolicy::class, AccessType::Edit)]
final readonly class RetainNoteCommand extends Command
{
    public function __construct(public string $text) {}
}
