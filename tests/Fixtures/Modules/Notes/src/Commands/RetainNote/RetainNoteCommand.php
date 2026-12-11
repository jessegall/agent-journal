<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\RetainNote;

use App\Deprecated\Bus\Attributes\RetainedActorRequestKey;
use App\Deprecated\Bus\Command;

/**
 * A write whose request key belongs to its actor across sessions: answered for 30 days, refused for good after.
 *
 * @extends Command<int>
 */
#[RetainedActorRequestKey]
final readonly class RetainNoteCommand extends Command
{
    public function __construct(public string $text) {}
}
