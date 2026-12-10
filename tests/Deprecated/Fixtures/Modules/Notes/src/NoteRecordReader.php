<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes;

use App\Deprecated\Models\Support\ActorScope;
use Tests\Fixtures\Modules\Notes\Api\NoteValue;
use Tests\Fixtures\Modules\Notes\Contracts\NoteResolver;
use Tests\Fixtures\Modules\Notes\Models\Note;

/**
 * The module's private reader of its own table.
 */
final readonly class NoteRecordReader implements NoteResolver
{
    public function note(string $noteId): NoteValue
    {
        $text = (string) Note::query()->withoutGlobalScope(ActorScope::class)->whereKey($noteId)->value('text');

        return new NoteValue($noteId, $text);
    }
}
