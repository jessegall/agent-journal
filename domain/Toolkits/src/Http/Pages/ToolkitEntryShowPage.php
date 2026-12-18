<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Pages;

use App\Engine\Options\Option;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\RecordReader;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\SelectsRecord;
use App\Http\Screens\Attributes\Route;
use Domain\Profiles\Events\ProfileEvent;
use Domain\Toolkits\Data\ToolkitPositionData;
use Domain\Toolkits\Events\ToolkitSelectionEvent;
use Domain\Toolkits\Http\Layouts\ToolkitCataloguePageLayout;
use Domain\Toolkits\Http\Requests\ToolkitEntryRequest;
use Domain\Toolkits\Http\Resolvers\ToolkitPositionResolver;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One toolkit or install step beside the list of toolkits.
 */
#[TypeScript]
#[Route('/toolkits/{entry}', 'toolkits.show')]
final class ToolkitEntryShowPage extends ToolkitCataloguePageLayout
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
    #[DataResolver(ToolkitPositionResolver::class, invalidatedBy: [ToolkitSelectionEvent::class, ProfileEvent::class])]
    public LiveProp|ToolkitPositionData $position;

    #[Override]
    protected function slotComponent(): Option
    {
        return self::relativeComponent('components/reader/ToolkitReader');
    }
}
