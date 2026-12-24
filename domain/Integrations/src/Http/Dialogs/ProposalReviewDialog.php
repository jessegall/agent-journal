<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Dialogs;

use App\Engine\Options\Option;
use App\Http\Attributes\StepComponent;
use App\Http\Data\StepProgressData;
use App\Http\Dialogs\StepDialog;
use App\Http\Requests\DialogRequest;
use Domain\Integrations\Data\ProposalReviewFormData;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Support\ServiceDraftCache;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Shows what an agent proposed before it is approved or refused: where its requests go and what each action does.
 */
#[TypeScript]
#[StepComponent('components/service/ProposalReviewForm')]
final class ProposalReviewDialog extends StepDialog
{
    #[Hidden, FromContainer(DialogRequest::class)]
    public DialogRequest $request;

    #[Hidden, FromContainer(ServiceDraftCache::class)]
    public ServiceDraftCache $drafts;

    /**
     * The service as the agent described it.
     */
    #[Computed]
    public ClosureLazy|ProposalReviewFormData $proposalForm {
        get => Lazy::closure(
            fn (): ProposalReviewFormData => ProposalReviewFormData::fromServiceDraft($this->draft()),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepProgress(): Option
    {
        return Option::when(
            $this->draft()->reading->signIns !== [],
            static fn (): StepProgressData => StepProgressData::from([
                'step' => 2,
                'count' => 2,
            ]),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return $this->draft()->reading->name;
    }

    /**
     * The proposal the dialog is about, as it signs in.
     */
    private function draft(): ServiceDraftData
    {
        return $this->drafts->get($this->request->recordId());
    }
}
