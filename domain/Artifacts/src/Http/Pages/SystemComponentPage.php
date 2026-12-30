<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Enums\Icon;
use App\Http\Attributes\DiffersPerPage;
use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use Domain\Artifacts\Events\ArtifactScreenEvent;
use Domain\Artifacts\Events\ArtifactVersionEvent;
use Domain\Artifacts\Http\Data\SystemComponentData;
use Domain\Artifacts\Http\Layouts\SystemTabPageLayout;
use Domain\Artifacts\Http\Requests\SystemComponentRequest;
use Domain\Artifacts\Http\Resolvers\SystemComponentReader;
use Domain\Artifacts\Models\Artifact;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One component of a design system, on an address of its own.
 */
#[TypeScript]
#[Policy(Artifact::class, Authorize::Read)]
#[PageRequest(SystemComponentRequest::class)]
#[ChildAddress('components/{component}', 'artifacts.component')]
#[ChildScreen('component', 'artifacts.component', 'artifacts.system.tabs.components', Icon::Layers, 35, false)]
final class SystemComponentPage extends SystemTabPageLayout
{
    #[Hidden, FromContainer(SystemComponentReader::class)]
    public SystemComponentReader $components;

    #[Hidden, FromContainer(SystemComponentRequest::class)]
    public SystemComponentRequest $asked;

    /**
     * The component the address names.
     */
    #[Computed, DiffersPerPage]
    public LiveProp|ClosureLazy|SystemComponentData $detail {
        get => $this->followed(
            fn (): SystemComponentData => $this->components->componentOf(
                $this->asked->record(),
                $this->asked->component(),
            ),
            [ArtifactScreenEvent::class, ArtifactVersionEvent::class],
        );
    }

    #[Override]
    public function component(): string
    {
        return 'artifacts/SystemComponent';
    }

    #[Override]
    protected function openTab(): string
    {
        return 'components';
    }
}
