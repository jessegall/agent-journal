<?php

declare(strict_types=1);

namespace Tests\Fixtures\LazyPageObjects;

use App\Http\Pages\Resolver;

/**
 * @extends Resolver<NoteData>
 */
final class NoteResolver extends Resolver
{
    public function resolve(): NoteData
    {
        return new NoteData('A note');
    }
}
