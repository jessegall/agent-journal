<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Dialogs;

use App\Engine\SignIns\Contracts\OutsideService;
use App\Http\Attributes\StepComponent;
use Domain\Integrations\Services\GitServerVersionControl;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Connects an account of a Git server with the address of a repository there, a user name and a key.
 */
#[TypeScript]
#[StepComponent('components/account/GitServerForm')]
final class GitServerDialog extends ConnectGitDialog
{
    #[Hidden, FromContainer(GitServerVersionControl::class)]
    public GitServerVersionControl $server;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('integrations.git_server.title');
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
