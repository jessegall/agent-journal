<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Dialogs;

use App\Engine\SignIns\Contracts\OutsideService;
use App\Http\Attributes\StepComponent;
use Domain\Integrations\Services\GitlabVersionControl;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Connects an account of GitLab with a key, at gitlab.com or at a server of one's own.
 */
#[TypeScript]
#[StepComponent('components/account/GitServerForm')]
final class GitlabDialog extends ConnectGitDialog
{
    #[Hidden, FromContainer(GitlabVersionControl::class)]
    public GitlabVersionControl $server;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('integrations.gitlab.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function service(): OutsideService
    {
        return $this->server;
    }
}
