<?php

namespace Tests\Fixtures\RefactorTools\PageReaders;

use App\Engine\Records\RecordReference;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use Override;

/** @implements PageResolver<string> */
final readonly class SharedResolver implements PageResolver, PlacedResolver
{
    #[Override]
    public function resolve(): string
    {
        return 'Shared';
    }

    #[Override]
    public function place(): RecordReference
    {
        return RecordReference::to(Lamp::class, 'one');
    }
}
