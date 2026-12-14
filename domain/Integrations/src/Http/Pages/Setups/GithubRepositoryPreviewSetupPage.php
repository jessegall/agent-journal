<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages\Setups;

use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Screens\Attributes\Route;
use Domain\Integrations\Data\RepositoryPreviewData;
use Domain\Integrations\Http\Resolvers\RepositoryPreviewResolver;
use Override;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The setup's step that shows the branch and commit of the chosen repository before it is cloned.
 */
#[TypeScript]
#[Route('/setup/github/repositories/preview', 'setup.connect.github.repositories.preview')]
final class GithubRepositoryPreviewSetupPage extends SetupStepPageLayout
{
    private const int SHORT_COMMIT_LENGTH = 7;

    #[Hidden, FromContainer(RepositoryPreviewResolver::class)]
    public RepositoryPreviewResolver $previews;

    /**
     * What the clone copies: the repository, its branch and the commit at its tip.
     *
     * @var ClosureLazy|RepositoryPreviewData
     */
    #[Computed]
    public ClosureLazy|RepositoryPreviewData $preview {
        get => Lazy::closure($this->previews->preview(...));
    }

    /**
     * Where Clone posts the preview.
     */
    #[Computed]
    public string $confirmHref {
        get => route('setup.connect.github.repositories.store');
    }

    #[Override]
    public function component(): string
    {
        return 'setups/GithubRepositoryPreview';
    }

    #[Override]
    protected function title(): string
    {
        return __('integrations.pages.setups.github_repository_preview.title', ['repository' => $this->previews->preview()->repository]);
    }

    #[Override]
    protected function line(): string
    {
        $preview = $this->previews->preview();
        $commit = substr($preview->commit, 0, self::SHORT_COMMIT_LENGTH);

        return __('integrations.pages.setups.github_repository_preview.line', [
            'branch' => $preview->branch,
            'commit' => $commit,
        ]);
    }

    #[Override]
    protected function back(): Option
    {
        return new Some(route('setup.connect.github.repositories'));
    }

    #[Override]
    protected function primary(): Option
    {
        return new Some(SetupActionData::from(['label' => __('integrations.pages.setups.github_repository_preview.primary.label')]));
    }
}
