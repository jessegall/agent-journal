<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages;

use App\Engine\Options\Option;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\Route;
use Domain\Profiles\Data\NewImageData;
use Domain\Profiles\Events\ProfileEvent;
use Domain\Profiles\Events\ToolkitSelectionEvent;
use Domain\Profiles\Http\Layouts\ImagesPageLayout;
use Domain\Profiles\Http\Resolvers\AddableToolkitsResolver;
use Domain\Profiles\Http\Resolvers\NewImageResolver;
use Domain\Toolkits\Data\AddableToolkitsData;
use Domain\Toolkits\Events\ToolkitEntryEvent;
use Inertia\LiveProp;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A new image over the whole width: the profile it is for, an empty drop area and the toolkits to choose from.
 */
#[TypeScript]
#[Route('/toolkits/images/new', 'profiles.images.create')]
final class NewImagePage extends ImagesPageLayout
{
    /**
     * The profiles a new image can be for.
     */
    #[DataResolver(NewImageResolver::class, reloadSignals: [ToolkitSelectionEvent::class, ProfileEvent::class])]
    public LiveProp|NewImageData $newImage;

    /**
     * Every toolkit to add.
     */
    #[DataResolver(AddableToolkitsResolver::class, reloadSignals: [ToolkitEntryEvent::class])]
    public LiveProp|AddableToolkitsData $addable;

    #[Override]
    protected function slotComponent(): Option
    {
        return self::relativeComponent('components/image/NewImageReader');
    }

    #[Override]
    protected function isListHidden(): bool
    {
        return true;
    }
}
