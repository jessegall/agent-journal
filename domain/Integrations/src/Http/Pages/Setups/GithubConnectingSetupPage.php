<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages\Setups;

use App\Http\Attributes\DataResolver;
use App\Http\Data\NextStepData;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Integrations\Data\CloneProgressData;
use Domain\Integrations\Data\StepLineData;
use Domain\Integrations\Http\Requests\SetupConnectGithubConnectingRequest;
use Domain\Integrations\Http\Resolvers\SetupGithubAccountResolver;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The setup's step that waits while the chosen repository is copied, and moves on once it is a project; a failed copy
 * offers Try again.
 */
#[TypeScript]
#[PageRequest(SetupConnectGithubConnectingRequest::class)]
#[Route('/setup/github/connecting', 'setup.connect.github.connecting')]
final class GithubConnectingSetupPage extends SetupStepPageLayout
{
    #[Hidden, FromContainer(SetupGithubAccountResolver::class)]
    public SetupGithubAccountResolver $setup;

    /**
     * The step's texts.
     */
    #[Computed]
    public ClosureLazy|CloneProgressData $progress {
        get => Lazy::closure(static fn (): CloneProgressData => CloneProgressData::from());
    }

    /**
     * How far the clone came, reloaded when an import changes.
     */
    #[Computed]
    public LiveProp|string $importStatus {
        get => DataResolver::liveReadWithLateEvents($this->setup->importStatus(...), $this->setup->importEvents(...));
    }

    /**
     * Why it did not become a project, reloaded when an import changes.
     */
    #[Computed]
    public LiveProp|string $importFailure {
        get => DataResolver::liveReadWithLateEvents($this->setup->importFailure(...), $this->setup->importEvents(...));
    }

    /**
     * The steps of the clone, each with where it stands, reloaded when an import changes.
     *
     * @var LiveProp|list<StepLineData>
     */
    #[Computed]
    #[DataCollectionOf(StepLineData::class)]
    public LiveProp|array $importSteps {
        get => DataResolver::liveReadWithLateEvents($this->setup->importSteps(...), $this->setup->importEvents(...));
    }

    /**
     * Where the step goes once the repository is a project.
     */
    #[Computed]
    public ClosureLazy|NextStepData $nextStep {
        get => Lazy::closure(fn (): NextStepData => NextStepData::at($this->stageAfter()));
    }

    /**
     * Where Try again goes: the repositories.
     */
    #[Computed]
    public ClosureLazy|NextStepData $retryStep {
        get => Lazy::closure(fn (): NextStepData => NextStepData::at(route('setup.connect.github.repositories')));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'setups/GithubConnecting';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return CloneProgressData::title();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): string
    {
        return $this->setup->import()->repository;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function isCentred(): bool
    {
        return true;
    }
}
