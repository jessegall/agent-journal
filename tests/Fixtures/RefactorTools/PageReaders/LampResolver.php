<?php

namespace Tests\Fixtures\RefactorTools\PageReaders;

use App\Engine\Records\RecordReference;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use Override;

/** @implements PageResolver<string> */
final readonly class LampResolver implements PageResolver, PlacedResolver
{
    public function __construct(private LampRequest $request) {}

    #[Override]
    public function resolve(): string
    {
        return 'Lamp';
    }

    #[Override]
    public function place(): RecordReference
    {
        return RecordReference::to(Lamp::class, $this->request->recordId());
    }
}
