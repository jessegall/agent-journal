<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Layouts;

use App\Engine\Options\Option;
use App\Http\Attributes\DiffersPerPage;
use Domain\Artifacts\Events\ArtifactEvent;
use Domain\Artifacts\Http\Data\ArtifactLineData;
use Domain\Artifacts\Http\Data\ArtifactSheetData;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * A page that shows the screens of one version.
 */
abstract class ArtifactScreensPageLayout extends ArtifactPageLayout
{
    /**
     * The open screen, or every one in its rows.
     */
    #[Computed, DiffersPerPage]
    public LiveProp|ClosureLazy|ArtifactSheetData $sheet {
        get => $this->followed(
            fn (): ArtifactSheetData => $this->reader->sheetOf(
                $this->request->record(),
                $this->request->versionNumber(),
                $this->request->screenNumber(),
                $this->request->isOverview(),
            ),
            [ArtifactEvent::class],
        );
    }

    #[Override]
    public function component(): string
    {
        return 'artifacts/Show';
    }

    #[Override]
    protected function readLine(): ArtifactLineData
    {
        $request = $this->request;
        $open = Option::when(! $request->isOverview(), static fn (): int => $request->screenNumber());

        return $this->reader->lineOf($request->record(), $request->versionNumber(), $open);
    }
}
