<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\TwoRoomsNote;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Support\ActorReference;
use App\Support\Command;
use Tests\Fixtures\Modules\Notes\Policies\NoteWorkPolicy;

/**
 * Writes the notes of two rooms in one request, each room a child receipted in its own partition.
 *
 * @extends Command<list<int>>
 */
#[Authorize(NoteWorkPolicy::class, AccessType::Create)]
final readonly class TwoRoomsNoteCommand extends Command
{
    /**
     * @param  list<ActorReference>  $first
     * @param  list<ActorReference>  $second
     */
    public function __construct(public array $first, public array $second) {}
}
