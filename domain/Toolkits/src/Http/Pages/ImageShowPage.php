<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Pages;

use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\Route;
use Domain\Profiles\Events\ProfileEvent;
use Domain\Toolkits\Data\ImageData;
use Domain\Toolkits\Data\ImageDraftData;
use Domain\Toolkits\Data\ToolkitAdditionsData;
use Domain\Toolkits\Events\ToolkitBuildEvent;
use Domain\Toolkits\Events\ToolkitSelectionEvent;
use Domain\Toolkits\Http\Layouts\ToolkitsPageLayout;
use Domain\Toolkits\Http\Resolvers\ImageDraftResolver;
use Domain\Toolkits\Http\Resolvers\ImageResolver;
use Domain\Toolkits\Http\Resolvers\ToolkitAdditionsResolver;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Override;
use PhpOption\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The image of one profile beside the list of toolkits.
 */
#[TypeScript]
#[Route('/toolkits/images/{profile}', 'toolkits.images.show')]
final class ImageShowPage extends ToolkitsPageLayout
{
    #[DataResolver(ImageResolver::class, invalidatedBy: [
        ToolkitBuildEvent::class,
        ToolkitSelectionEvent::class,
        ProfileEvent::class,
    ])]
    public LiveProp|ImageData $image;

    #[DataResolver(ImageDraftResolver::class)]
    public OptionalProp|ImageDraftData $draft;

    /**
     * Every toolkit to add, read when a phone asks for them.
     */
    #[DataResolver(ToolkitAdditionsResolver::class)]
    public OptionalProp|ToolkitAdditionsData $additions;

    #[Override]
    protected function slotComponent(): Option
    {
        return self::relativeComponent('components/image/ImageReader');
    }
}
