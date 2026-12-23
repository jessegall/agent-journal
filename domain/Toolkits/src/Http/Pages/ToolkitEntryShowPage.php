<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Pages;

use App\Http\Attributes\RecordReader;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Toolkits\Http\Layouts\ToolkitCataloguePageLayout;
use Domain\Toolkits\Http\Requests\ToolkitEntryRequest;
use Domain\Toolkits\Http\Requests\ToolkitShowRequest;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One toolkit or install step beside the list of toolkits.
 */
#[TypeScript]
#[Route('/toolkits/{entry}', 'toolkits.show')]
#[PageRequest(ToolkitShowRequest::class)]
final class ToolkitEntryShowPage extends ToolkitCataloguePageLayout
{
    use HasRecordReader;

    #[Hidden, FromContainer(ToolkitEntryRequest::class)]
    public ToolkitEntryRequest $request;

    /**
     * The entry the address names, as its reader shows it.
     */
    #[RecordReader(ToolkitEntryRequest::class)]
    public LiveProp|RecordReaderData $reader;
}
