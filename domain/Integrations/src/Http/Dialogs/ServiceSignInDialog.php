<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Dialogs;

use App\Engine\Options\Option;
use App\Http\Attributes\StepComponent;
use App\Http\Data\StepProgressData;
use App\Http\Dialogs\StepDialog;
use App\Http\Requests\DialogRequest;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Data\ServiceSignInFormData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\RemoteMcp\RemoteSignIn;
use Domain\Integrations\Support\ServiceDraftCache;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Signs a service in before it is reviewed.
 */
#[TypeScript]
#[StepComponent('components/service/ServiceSignInForm')]
final class ServiceSignInDialog extends StepDialog
{
    #[Hidden, FromContainer(DialogRequest::class)]
    public DialogRequest $request;

    #[Hidden, FromContainer(ServiceDraftCache::class)]
    public ServiceDraftCache $drafts;

    #[Hidden, FromContainer(RemoteSignIn::class)]
    public RemoteSignIn $signIn;

    /**
     * The ways to sign in.
     */
    #[Computed]
    public ClosureLazy|ServiceSignInFormData $signInForm {
        get => Lazy::closure(
            fn (): ServiceSignInFormData => ServiceSignInFormData::ofDraft(
                $this->draft(),
                $this->signIn->returnAddress(),
            ),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepProgress(): Option
    {
        return $this->draft()->proposalId->map(static fn (): StepProgressData => StepProgressData::from([
            'step' => 1,
            'count' => 2,
        ]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        $draft = $this->draft();

        if ($draft->isChange()) {
            $account = IntegrationAccount::query()->findOrFail($draft->accountId);

            return __('integrations.change_review.title', ['name' => $account->displayName()]);
        }

        return __('integrations.service_sign_in.title', ['name' => $draft->reading->name]);
    }

    /**
     * The service the dialog is about.
     */
    private function draft(): ServiceDraftData
    {
        return $this->drafts->get($this->request->recordId());
    }
}
