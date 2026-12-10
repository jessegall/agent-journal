<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Layouts\Setups;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Contracts\LiveValueMarker;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Pages\Setups\Data\SetupCursorData;
use App\Deprecated\Http\Pages\Setups\Data\SetupStepLayoutData;
use App\Deprecated\Http\Pages\Setups\Resolvers\SetupCursorDataResolver;
use App\Deprecated\Http\Requests\Setups\SetupRequest;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use App\Deprecated\Http\Layouts\Setups\SetupPageLayout;

/**
 * A setup step's page object. A step names its title, its line and the buttons and cards it offers; the base sends
 * the run's cursor and the whole configuration of the setup frame, read again whenever the run changes.
 *
 * @deprecated
 */
abstract class SetupStepPageLayout extends SetupPageLayout
{
    #[DataResolver(
        SetupCursorDataResolver::class,
        invalidatedBy: [PageData::SetupRun],
        subjectRequest: SetupRequest::class,
    )]
    public LiveProp|SetupCursorData $cursor;

    #[Hidden, FromContainer(LiveValueMarker::class)]
    public LiveValueMarker $layoutLive;

    #[Hidden, FromContainer(SetupRequest::class)]
    public SetupRequest $setupRequest;

    #[Computed]
    public LiveProp|SetupStepLayoutData $layout {
        get => $this->layout ??= $this->liveLayout();
    }

    /**
     * The layout, read again whenever this run changes.
     */
    private function liveLayout(): mixed
    {
        $runEvent = PageData::SetupRun->eventNameFor($this->setupRequest->runId());

        return $this->layoutLive->on($this->layoutOf(...), [$runEvent]);
    }
}
