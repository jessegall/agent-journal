<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Enums\Icon;
use App\Http\Attributes\DiffersPerPage;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use Domain\Artifacts\Events\ArtifactScreenEvent;
use Domain\Artifacts\Events\ArtifactVersionEvent;
use Domain\Artifacts\Http\Data\SystemListingData;
use Domain\Artifacts\Http\Layouts\SystemTabPageLayout;
use Domain\Artifacts\Http\Requests\SystemComponentsRequest;
use Domain\Artifacts\Http\Resolvers\SystemListingReader;
use Domain\Artifacts\Models\Artifact;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The components of a design system, in groups and with a search.
 */
#[TypeScript]
#[Policy(Artifact::class, Authorize::Read)]
#[PageRequest(SystemComponentsRequest::class)]
#[ChildScreen('components', 'artifacts.components', 'artifacts.system.tabs.components', Icon::Layers, 30)]
final class SystemComponentsPage extends SystemTabPageLayout
{
    #[Hidden, FromContainer(SystemListingReader::class)]
    public SystemListingReader $components;

    #[Hidden, FromContainer(SystemComponentsRequest::class)]
    public SystemComponentsRequest $asked;

    /**
     * The components the group and the words of the query ask for.
     */
    #[Computed, DiffersPerPage]
    public LiveProp|ClosureLazy|SystemListingData $listing {
        get => $this->followed(
            fn (): SystemListingData => $this->components->listingOf(
                $this->asked->record(),
                $this->asked->group(),
                $this->asked->search(),
            ),
            [ArtifactScreenEvent::class, ArtifactVersionEvent::class],
        );
    }

    #[Override]
    public function component(): string
    {
        return 'artifacts/SystemComponents';
    }

    #[Override]
    protected function openTab(): string
    {
        return 'components';
    }
}
