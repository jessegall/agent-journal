<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages\Setups;

use App\Http\Attributes\DataResolver;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use Domain\Integrations\Enums\RepositoryImportStatus;
use Domain\Integrations\Events\RepositoryImportEvent;
use Domain\Integrations\Http\Resolvers\SetupGithubAccountResolver;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The setup's step that waits while the chosen repository is copied, and moves on once it is a project.
 */
#[TypeScript]
final class GithubConnectingSetupPage extends SetupStepPageLayout
{
    #[Hidden, FromContainer(SetupGithubAccountResolver::class)]
    public SetupGithubAccountResolver $setup;

    public string $continueLabel = 'Continue';

    public string $failedText = 'The repository could not be copied.';

    public string $tryAgainLabel = 'Try again';

    /**
     * How far the import came: cloning, cloned or failed; reloaded as the import changes.
     */
    #[Computed]
    public LiveProp|string $importStatus {
        get => DataResolver::liveReadOf($this->readImportStatus(...), [RepositoryImportEvent::class]);
    }

    /**
     * Where the step goes once the repository is a project.
     */
    #[Computed]
    public string $nextHref {
        get => $this->stageAfter();
    }

    /**
     * Where Try again goes: the repository picker.
     */
    #[Computed]
    public string $retryHref {
        get => route('setup.connect.github.repositories');
    }

    /**
     * The step under the Integrations domain's setup pages.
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
    protected function title(): string
    {
        return 'Connecting';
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

    /**
     * The import's status as the page reads it.
     */
    private function readImportStatus(): string
    {
        $status = $this->setup->import()->status;

        if ($status === RepositoryImportStatus::Waiting) {
            return 'cloning';
        }

        return $status->value;
    }
}
