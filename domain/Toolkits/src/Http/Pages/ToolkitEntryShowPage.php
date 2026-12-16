<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Pages;

use App\Http\Attributes\DataResolver;
use App\Http\Attributes\RecordReader;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\SelectsRecord;
use App\Http\Screens\Attributes\Route;
use Domain\Profiles\Events\ProfileEvent;
use Domain\Toolkits\Data\ToolkitPlacementData;
use Domain\Toolkits\Events\ToolkitSelectionEvent;
use Domain\Toolkits\Http\Layouts\ToolkitsPageLayout;
use Domain\Toolkits\Http\Requests\ToolkitEntryRequest;
use Domain\Toolkits\Http\Resolvers\ToolkitPlacementResolver;
use Inertia\LiveProp;
use Override;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One toolkit, tool or install step beside the list.
 */
#[TypeScript]
#[Route('/toolkits/{entry}', 'toolkits.show')]
final class ToolkitEntryShowPage extends ToolkitsPageLayout
{
    use SelectsRecord;

    #[Hidden, FromContainer(ToolkitEntryRequest::class)]
    public ToolkitEntryRequest $request;

    /**
     * The entry the address names, as its reader shows it.
     */
    #[RecordReader(ToolkitEntryRequest::class)]
    public LiveProp|RecordReaderData $reader;

    /**
     * The images the toolkit can be put on.
     */
    #[DataResolver(ToolkitPlacementResolver::class, invalidatedBy: [ToolkitSelectionEvent::class, ProfileEvent::class])]
    public LiveProp|ToolkitPlacementData $placement;

    #[Override]
    protected function slotComponent(): Option
    {
        return self::relativeComponent('components/reader/ToolkitReader');
    }
}
