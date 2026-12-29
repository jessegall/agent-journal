<?php

namespace Tests\Fixtures\RefactorTools\PageReaders;

use App\Engine\Records\RecordReference;
use Override;
use App\Http\Pages\Contracts\PageReader;
use App\Http\Attributes\DataResolver;

/** @implements PageReader<string> */
final readonly class LampResolver implements PageReader
{
    public function __construct(private LampRequest $request) {}
    #[Override]
    public function read(): string
    {
        return 'Lamp';
    }
    /** Gives the record that receives the page signals. */
    private function place(): RecordReference
    {
        return RecordReference::to(Lamp::class, $this->request->recordId());
    }
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(): array
    {
        $place = $this->place();
        $signals = [];
        $signals[] = ['broadcastName' => DataResolver::broadcastNameAt(LampChanged::class, $place)];
        return $signals;
    }
}
