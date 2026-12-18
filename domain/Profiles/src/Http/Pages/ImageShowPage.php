<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages;

use App\Engine\Options\Option;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\Route;
use Domain\Profiles\Data\ImageData;
use Domain\Profiles\Data\ImageDraftData;
use Domain\Profiles\Events\ProfileEvent;
use Domain\Profiles\Events\ToolkitSelectionEvent;
use Domain\Profiles\Http\Layouts\ImagesPageLayout;
use Domain\Profiles\Http\Resolvers\AddableToolkitsResolver;
use Domain\Profiles\Http\Resolvers\ImageDraftResolver;
use Domain\Profiles\Http\Resolvers\ImageResolver;
use Domain\Toolkits\Data\AddableToolkitsData;
use Domain\Toolkits\Events\ToolkitBuildEvent;
use Domain\Toolkits\Events\ToolkitEntryEvent;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The image of one profile beside the list of toolkits.
 */
#[TypeScript]
#[Route('/toolkits/images/{profile}', 'profiles.images.show')]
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
