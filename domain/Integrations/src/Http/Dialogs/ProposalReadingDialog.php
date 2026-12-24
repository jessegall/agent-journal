<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Dialogs;

use App\Http\Attributes\StepComponent;
use App\Http\Dialogs\StepDialog;
use App\Http\Requests\DialogRequest;
use Domain\Integrations\Data\ProposalReadingFormData;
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
 * Reads the address an agent gave in place of a description, before what stands there is signed in to and reviewed.
 */
#[TypeScript]
#[StepComponent('components/service/ProposalReadingForm')]
final class ProposalReadingDialog extends StepDialog
{
    #[Hidden, FromContainer(DialogRequest::class)]
    public DialogRequest $request;

    #[Hidden, FromContainer(ServiceDraftCache::class)]
    public ServiceDraftCache $drafts;

    /**
     * The address and what is done there.
     */
    #[Computed]
    public ClosureLazy|ProposalReadingFormData $readingForm {
        get => Lazy::closure(
            fn (): ProposalReadingFormData => ProposalReadingFormData::fromServiceDraft($this->draft()),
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
     * The proposal the dialog is about.
     */
    private function draft(): ServiceDraftData
    {
        return $this->drafts->get($this->request->recordId());
    }
}
