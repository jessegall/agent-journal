<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Enums\Icon;
use App\Http\Attributes\DiffersPerPage;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use Domain\Artifacts\Events\ArtifactChoiceEvent;
use Domain\Artifacts\Events\ArtifactVersionEvent;
use Domain\Artifacts\Http\Data\SystemRulesData;
use Domain\Artifacts\Http\Data\SystemStandingData;
use Domain\Artifacts\Http\Layouts\SystemTabPageLayout;
use Domain\Artifacts\Http\Requests\SystemRulesRequest;
use Domain\Artifacts\Http\Resolvers\SystemRulesReader;
use Domain\Artifacts\Models\Artifact;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The rules of a design system, with the yes they wait for.
 */
#[TypeScript]
#[PageRequest(SystemRulesRequest::class)]
#[Policy(Artifact::class, Authorize::Read)]
#[ChildScreen('rules', 'artifacts.rules', 'artifacts.system.tabs.rules', Icon::File, 40)]
final class SystemRulesPage extends SystemTabPageLayout
{
    #[Hidden, FromContainer(SystemRulesReader::class)]
    public SystemRulesReader $rulesReader;

    /**
     * The rules of the newest version.
     */
    #[Computed, DiffersPerPage]
    public LiveProp|ClosureLazy|SystemRulesData $rules {
        get => $this->followed(
            fn (): SystemRulesData => $this->rulesReader->rulesOf($this->request->record()),
            [ArtifactVersionEvent::class],
        );
    }

    /**
     * What waits for the person.
     */
    #[Computed, DiffersPerPage]
    public LiveProp|ClosureLazy|SystemStandingData $standing {
        get => $this->followed(
            fn (): SystemStandingData => $this->rulesReader->standingOf(
                $this->request->record(),
                $this->viewer->actor(),
            ),
            [ArtifactVersionEvent::class, ArtifactChoiceEvent::class],
        );
    }

    #[Override]
    public function component(): string
    {
        return 'artifacts/SystemRules';
    }

    #[Override]
    protected function openTab(): string
    {
        return 'rules';
    }
}
