<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Http\Pages;

use App\Web\Creation\Contracts\ContextPageBuilder;
use App\Web\Creation\SurfaceContext;
use Tests\Fixtures\Modules\Notes\Data\NotesPageData;
use Tests\Fixtures\Modules\Notes\Models\Note;

/**
 * The notes window: every note the calling actor may see, newest first.
 */
final readonly class NotesPageBuilder implements ContextPageBuilder
{
    public function build(SurfaceContext $context): NotesPageData
    {
        $notes = Note::query()->forActor()->latest('id')->get(['text']);
        $texts = array_values($notes->map(fn (Note $note) => $note->text)->all());

        return NotesPageData::build()->texts($texts)->finish();
    }
}
