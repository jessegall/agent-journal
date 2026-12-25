<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Dialogs;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\SignIns\Data\SignInFormData;
use App\Engine\SignIns\SavedKeyReader;
use App\Http\Attributes\StepComponent;
use App\Http\Data\StepProgressData;
use App\Http\Dialogs\StepDialog;
use Domain\Integrations\Services\GitServerVersionControl;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Connects an account of a Git server with the address of a repository there, a user name and a key.
 */
#[TypeScript]
#[StepComponent('components/account/GitServerForm')]
final class GitServerDialog extends StepDialog
{
    #[Hidden, FromContainer(GitServerVersionControl::class)]
    public GitServerVersionControl $server;

    #[Hidden, FromContainer(SavedKeyReader::class)]
    public SavedKeyReader $savedKeys;

    /**
     * The fields to sign in with.
     */
    #[Computed]
    public ClosureLazy|SignInFormData $signInForm {
        get => Lazy::closure(fn (): SignInFormData => SignInFormData::of(
            $this->server,
            route('integrations.git-servers.store'),
            $this->savedKeys->picker(),
        ));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepProgress(): Option
    {
        return new Some(StepProgressData::from([
            'step' => 2,
            'count' => 2,
        ]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('integrations.git_server.title');
    }
}
