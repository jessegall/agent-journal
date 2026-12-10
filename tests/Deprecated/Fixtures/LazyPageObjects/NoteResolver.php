<?php

declare(strict_types=1);

namespace Tests\Fixtures\LazyPageObjects;

use App\Deprecated\Http\Pages\PageDataResolver;


/**
 * @extends PageDataResolver<NoteData>
 */
final class NoteResolver extends PageDataResolver
{
    protected function resolveValue(): NoteData
    {
        return new NoteData('A note');
    }
}
