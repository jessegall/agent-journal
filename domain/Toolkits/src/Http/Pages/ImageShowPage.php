<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Pages;

use App\Engine\Options\Option;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\Route;
use Domain\Profiles\Events\ProfileEvent;
use Domain\Toolkits\Data\AddableToolkitsData;
use Domain\Toolkits\Data\ImageData;
use Domain\Toolkits\Data\ImageDraftData;
use Domain\Toolkits\Events\ToolkitBuildEvent;
use Domain\Toolkits\Events\ToolkitEntryEvent;
use Domain\Toolkits\Events\ToolkitSelectionEvent;
use Domain\Toolkits\Http\Layouts\ImagesPageLayout;
use Domain\Toolkits\Http\Resolvers\AddableToolkitsResolver;
use Domain\Toolkits\Http\Resolvers\ImageDraftResolver;
use Domain\Toolkits\Http\Resolvers\ImageResolver;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The image of one profile beside the list of toolkits.
 */
#[TypeScript]
#[Route('/toolkits/images/{profile}', 'toolkits.images.show')]
final class ImageShowPage extends ImagesPageLayout
{
    #[DataResolver(ImageResolver::class, reloadSignals: [
        ToolkitBuildEvent::class,
        ToolkitSelectionEvent::class,
        ProfileEvent::class,
    ])]
    public LiveProp|ImageData $image;

    #[DataResolver(ImageDraftResolver::class)]
    public OptionalProp|ImageDraftData $draft;

    /**
     * Every toolkit to add, beside the image.
     */
    #[DataResolver(AddableToolkitsResolver::class, reloadSignals: [ToolkitEntryEvent::class])]
    public LiveProp|AddableToolkitsData $addable;

    #[Override]
    protected function slotComponent(): Option
    {
        return self::relativeComponent('components/image/ImageReader');
    }

    #[Override]
    protected function isListHidden(): bool
    {
        return true;
    }
}
