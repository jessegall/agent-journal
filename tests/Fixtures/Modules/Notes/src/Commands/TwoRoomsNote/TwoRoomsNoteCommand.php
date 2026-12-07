<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\TwoRoomsNote;

use App\Actors\ActorReference;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Command;
use Tests\Fixtures\Modules\Notes\Policies\NoteWorkPolicy;

/**
 * Writes the notes of two rooms in one request, each room a child receipted in its own partition.
 *
 * @extends Command<list<int>>
 */
#[HandledBy(TwoRoomsNoteHandler::class)]
#[Authorize(NoteWorkPolicy::class, AccessType::Create)]
final readonly class TwoRoomsNoteCommand extends Command
{
    /**
     * @param  list<ActorReference>  $first
     * @param  list<ActorReference>  $second
     */
    public function __construct(public array $first, public array $second) {}
}
