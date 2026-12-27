<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Dialogs;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\SignIns\Contracts\OutsideService;
use App\Engine\SignIns\Data\SignInFormData;
use App\Engine\SignIns\SavedKeyReader;
use App\Http\Data\StepProgressData;
use App\Http\Dialogs\StepDialog;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * Connects an account at a server with Git repositories, with the fields its service names.
 */
abstract class ConnectGitDialog extends StepDialog
{
    #[Hidden, FromContainer(SavedKeyReader::class)]
    public SavedKeyReader $savedKeys;

    /**
     * The fields to sign in with.
     */
    #[Computed]
    public ClosureLazy|SignInFormData $signInForm {
        get => Lazy::closure($this->buildForm(...));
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
     * The service that is signed in to.
     */
    abstract protected function service(): OutsideService;

    /**
     * The fields of the service, sent to where its account is made.
     */
    private function buildForm(): SignInFormData
    {
        $service = $this->service();
        $href = route('integrations.git-servers.store', ['service' => $service->key()]);

        return SignInFormData::of($service, $href, $this->savedKeys->picker());
    }
}
