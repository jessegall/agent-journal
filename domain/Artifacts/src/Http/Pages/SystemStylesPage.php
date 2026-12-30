<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Enums\Icon;
use App\Http\Attributes\DiffersPerPage;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use Domain\Artifacts\Events\ArtifactVersionEvent;
use Domain\Artifacts\Http\Data\SystemStylesData;
use Domain\Artifacts\Http\Layouts\SystemTabPageLayout;
use Domain\Artifacts\Http\Requests\SystemStylesRequest;
use Domain\Artifacts\Models\Artifact;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The colours, type and shape of a design system.
 */
#[TypeScript]
#[PageRequest(SystemStylesRequest::class)]
#[Policy(Artifact::class, Authorize::Read)]
#[ChildScreen('styles', 'artifacts.styles', 'artifacts.system.tabs.styles', Icon::Layers, 20)]
final class SystemStylesPage extends SystemTabPageLayout
{
    /**
     * The colours, type and shape of the newest version.
     */
    #[Computed, DiffersPerPage]
    public LiveProp|ClosureLazy|SystemStylesData $styles {
        get => $this->followed(
            fn (): SystemStylesData => $this->systemReader->stylesOf($this->request->record()),
            [ArtifactVersionEvent::class],
        );
    }

    #[Override]
    public function component(): string
    {
        return 'artifacts/SystemStyles';
    }

    #[Override]
    protected function openTab(): string
    {
        return 'styles';
    }
}
