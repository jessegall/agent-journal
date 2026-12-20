<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages;

use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Profiles\Data\ImageData;
use Domain\Profiles\Data\ImageDraftData;
use Domain\Profiles\Events\ProfileEvent;
use Domain\Profiles\Events\ToolkitSelectionEvent;
use Domain\Profiles\Http\Layouts\ProfilePanelPageLayout;
use Domain\Profiles\Http\Resolvers\AddableToolkitsResolver;
use Domain\Profiles\Http\Resolvers\ImageDraftResolver;
use Domain\Profiles\Http\Resolvers\ImageResolver;
use Domain\Toolkits\Data\AddableToolkitsData;
use Domain\Toolkits\Events\ToolkitBuildEvent;
use Domain\Toolkits\Events\ToolkitEntryEvent;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A profile's Toolkits tab: the toolkits its agents start with, chosen from every toolkit there is.
 */
#[TypeScript]
#[PanelComponent('components/image/ToolkitsPanel')]
#[ChildScreen('toolkits', 'profiles.toolkits', 'profiles.toolkits.label', Icon::Toolbox, 5)]
final class ProfileToolkitsPage extends ProfilePanelPageLayout
{
    #[DataResolver(ImageResolver::class, reloadSignals: [
        ToolkitBuildEvent::class,
        ToolkitSelectionEvent::class,
        ProfileEvent::class,
    ])]
    public LiveProp|ImageData $image;

    /**
     * The toolkits chosen but not saved yet, read after each change.
     */
    #[DataResolver(ImageDraftResolver::class)]
    public OptionalProp|ImageDraftData $draft;

    /**
     * Every toolkit to add.
     */
    #[DataResolver(AddableToolkitsResolver::class, reloadSignals: [ToolkitEntryEvent::class])]
    public LiveProp|AddableToolkitsData $addable;
}
