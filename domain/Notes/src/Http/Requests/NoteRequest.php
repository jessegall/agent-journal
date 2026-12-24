<?php

declare(strict_types=1);

namespace Domain\Notes\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Notes\Models\Note;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of a page about one note.
 */
#[Scoped]
class NoteRequest extends RecordRequest
{
    /**
     * The note the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): Note
    {
        return once(fn (): Note => Note::query()->findOrFail($this->recordId()));
    }

    /**
     * The route value that holds the note's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'note';
    }
}
