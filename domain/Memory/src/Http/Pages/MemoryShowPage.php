<?php

declare(strict_types=1);

namespace Domain\Memory\Http\Pages;

use App\Http\Attributes\DataResolver;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\ShowsRecordReader;
use Domain\Memory\Http\Layouts\MemoryPageLayout;
use Domain\Memory\Http\Requests\MemoryRequest;
use Domain\Memory\Http\Resolvers\MemoryReaderResolver;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One memory beside the list. Opening it changes nothing.
 */
#[TypeScript]
final class MemoryShowPage extends MemoryPageLayout
{
    use ShowsRecordReader;

    #[Hidden, FromContainer(MemoryRequest::class)]
    public MemoryRequest $request;

    #[DataResolver(MemoryReaderResolver::class)]
    public RecordReaderData $reader;
}
