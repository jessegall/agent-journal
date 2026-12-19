<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages;

use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageComponentData;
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
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A profile's Toolkits tab: the toolkits its agents start with, chosen from every toolkit there is.
 */
#[TypeScript]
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

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'toolkits';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function label(): string
    {
        return __('profiles.toolkits.label');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function icon(): Icon
    {
        return Icon::Toolbox;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function route(): string
    {
        return 'profiles.toolkits';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function position(): int
    {
        return 5;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function panelComponent(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, 'components/image/ToolkitsPanel');
    }
}
