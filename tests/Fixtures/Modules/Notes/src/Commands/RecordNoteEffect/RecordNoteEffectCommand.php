<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\RecordNoteEffect;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use Tests\Fixtures\Modules\Notes\Policies\NoteWorkPolicy;

/**
 * @extends Command<void>
 */
#[Authorize(NoteWorkPolicy::class, AccessType::Update)]
final readonly class RecordNoteEffectCommand extends Command
{
    public function __construct(public string $label) {}
}
