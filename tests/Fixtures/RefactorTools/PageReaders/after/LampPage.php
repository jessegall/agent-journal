<?php

namespace Tests\Fixtures\RefactorTools\PageReaders;

use App\Http\Attributes\DataResolver;
use App\Http\Data\RecordReaderData;
use Inertia\LiveProp;

final class LampPage
{
    #[DataResolver(LampResolver::class)]
    public LiveProp|string $title;

    #[DataResolver(LampReader::class)]
    public LiveProp|RecordReaderData $record;

    #[DataResolver(SharedResolver::class, reloadSignals: [LampChanged::class])]
    public LiveProp|string $left;

    #[DataResolver(SharedResolver::class, reloadSignals: [LampChanged::class])]
    public LiveProp|string $right;
}
