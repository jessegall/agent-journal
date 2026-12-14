<?php

declare(strict_types=1);

namespace Domain\Memory\Http\Pages;

use App\Http\Attributes\RecordReader;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Screens\Attributes\Route;
use Domain\Memory\Http\Layouts\MemoryPageLayout;
use Domain\Memory\Http\Requests\MemoryRequest;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One memory beside the list. Opening it changes nothing.
 */
#[TypeScript]
#[Route('/memories/{memory}', 'memories.show')]
final class MemoryShowPage extends MemoryPageLayout
{
    use HasRecordReader;

    #[Hidden, FromContainer(MemoryRequest::class)]
    public MemoryRequest $request;

    #[RecordReader(MemoryRequest::class)]
    public ClosureLazy|RecordReaderData $reader;
}
