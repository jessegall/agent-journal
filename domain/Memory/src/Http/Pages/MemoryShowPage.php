<?php

declare(strict_types=1);

namespace Domain\Memory\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\Attributes\RecordReader;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Layouts\Concerns\SendsRecordParts;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Memory\Http\Layouts\MemoryPageLayout;
use Domain\Memory\Http\Requests\MemoryRequest;
use Domain\Memory\Http\Requests\MemoryShowRequest;
use Domain\Memory\Models\Memory;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One memory beside the list. Opening it changes nothing.
 */
#[TypeScript]
#[PageRequest(MemoryShowRequest::class)]
#[Policy(Memory::class, Authorize::Read)]
#[Route('/memories/{memory}', 'memories.show')]
final class MemoryShowPage extends MemoryPageLayout
{
    use HasRecordReader;
    use SendsRecordParts;

    #[Hidden, FromContainer(MemoryRequest::class)]
    public MemoryRequest $request;

    #[RecordReader(MemoryRequest::class)]
    public LiveProp|RecordReaderData $reader;
}
