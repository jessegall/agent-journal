<?php

declare(strict_types=1);

namespace App\Http\Layouts\Setups;

use App\Http\Attributes\DataResolver;
use App\Http\Contracts\LiveValueMarker;
use App\Http\LiveEventList;
use App\Http\Pages\Setups\Data\SetupCursorData;
use App\Http\Pages\Setups\Data\SetupStepLayoutData;
use App\Http\Pages\Setups\Resolvers\SetupCursorDataResolver;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * A setup step's page object. A step names its title, its line and the buttons and cards it offers; the base sends
 * the run's cursor and the whole configuration of the setup frame, read again whenever what the pages show changes.
 */
abstract class SetupStepPageLayout extends SetupPageLayout
{
    #[DataResolver(SetupCursorDataResolver::class, invalidatedBy: LiveEventList::PAGE_CHANGES)]
    public LiveProp|SetupCursorData $cursor;

    #[Hidden, FromContainer(LiveValueMarker::class)]
    public LiveValueMarker $layoutLive;

    #[Computed]
    public LiveProp|SetupStepLayoutData $layout {
        get => $this->layout ??= $this->liveLayout();
    }

    /**
     * The layout, read again whenever what the pages show changes.
     */
    private function liveLayout(): mixed
    {
        return $this->layoutLive->on($this->layoutOf(...), LiveEventList::PAGE_CHANGES);
    }
}
