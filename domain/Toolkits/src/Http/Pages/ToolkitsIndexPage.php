<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Pages;

use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\Route;
use Domain\Profiles\Events\ProfileEvent;
use Domain\Toolkits\Data\ImageOverviewData;
use Domain\Toolkits\Events\ToolkitBuildEvent;
use Domain\Toolkits\Events\ToolkitSelectionEvent;
use Domain\Toolkits\Http\Layouts\ToolkitsPageLayout;
use Domain\Toolkits\Http\Resolvers\ImageOverviewResolver;
use Inertia\LiveProp;
use Override;
use PhpOption\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of toolkits beside a small card of every image.
 */
#[TypeScript]
#[Route('/toolkits', 'toolkits.index')]
final class ToolkitsIndexPage extends ToolkitsPageLayout
{
    #[DataResolver(ImageOverviewResolver::class, invalidatedBy: [ToolkitBuildEvent::class, ToolkitSelectionEvent::class, ProfileEvent::class])]
    public LiveProp|ImageOverviewData $overview;

    #[Override]
    protected function slotComponent(): Option
    {
        return self::relativeComponent('components/image/ImageOverview');
    }
}
