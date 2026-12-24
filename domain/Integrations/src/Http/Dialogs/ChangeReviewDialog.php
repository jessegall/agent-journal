<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Dialogs;

use App\Engine\Options\Option;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\StepComponent;
use App\Http\Data\StepProgressData;
use App\Http\Dialogs\StepDialog;
use App\Http\Requests\DialogRequest;
use Domain\Integrations\Data\ChangeReviewFormData;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Events\IntegrationAccountEvent;
use Domain\Integrations\Events\IntegrationProposalEvent;
use Domain\Integrations\Exceptions\ServiceDraftRefused;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationProposal;
use Domain\Integrations\Support\ServiceDraftCache;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Shows what an agent wants to change about an integration, before it is approved or refused.
 */
#[TypeScript]
#[StepComponent('components/service/ChangeReviewForm')]
final class ChangeReviewDialog extends StepDialog
{
    #[Hidden, FromContainer(DialogRequest::class)]
    public DialogRequest $request;

    #[Hidden, FromContainer(ServiceDraftCache::class)]
    public ServiceDraftCache $drafts;

    /**
     * The change, read again once its agent sends a newer one or the integration changes.
     */
    #[Computed]
    public LiveProp|ChangeReviewFormData $changeForm {
        get => DataResolver::liveReadOf(
            $this->readChange(...),
            [IntegrationProposalEvent::class, IntegrationAccountEvent::class],
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepProgress(): Option
    {
        return $this->draft()->signIn->map(static fn (): StepProgressData => StepProgressData::from([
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
        return __('integrations.change_review.title', ['name' => $this->account()->displayName()]);
    }

    /**
     * What the agent changes.
     */
    private function readChange(): ChangeReviewFormData
    {
        $draft = $this->draft();
        $proposalId = $draft->proposalId->getOrThrow(ServiceDraftRefused::expired());
        $proposal = IntegrationProposal::query()->findOrFail($proposalId);

        return ChangeReviewFormData::ofDraft($draft, $proposal, $this->account());
    }

    /**
     * The integration that changes.
     */
    private function account(): IntegrationAccount
    {
        return IntegrationAccount::query()->findOrFail($this->draft()->accountId);
    }

    /**
     * The proposal the dialog is about, as it signs in.
     */
    private function draft(): ServiceDraftData
    {
        return $this->drafts->get($this->request->recordId());
    }
}
