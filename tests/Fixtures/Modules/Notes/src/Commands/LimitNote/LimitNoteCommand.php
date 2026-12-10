<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\LimitNote;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use Tests\Fixtures\Modules\Notes\Policies\NoteWorkPolicy;

/**
 * A note of at most five characters, with an optional label of at most five.
 *
 * @extends Command<int>
 */
#[Authorize(NoteWorkPolicy::class, AccessType::Update)]
final readonly class LimitNoteCommand extends Command
{
    public function __construct(
        public string $text,
        public string|null $label = null,
    ) {}
}
