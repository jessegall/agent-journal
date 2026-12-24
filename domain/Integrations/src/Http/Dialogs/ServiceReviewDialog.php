<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Dialogs;

use App\Http\Attributes\DataResolver;
use App\Http\Attributes\StepComponent;
use Domain\Integrations\Data\ReviewedActionListData;
use Domain\Integrations\Data\ServiceReviewFormData;
use Domain\Integrations\Http\Resolvers\ReviewedActionsResolver;
use Inertia\OptionalProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Shows a service before it is saved: where its requests go and which actions it offers.
 */
#[TypeScript]
#[StepComponent('components/service/ServiceReviewForm')]
final class ServiceReviewDialog extends ServiceDraftDialog
{
    /**
     * The name, the address and the texts of the review.
     */
    #[Computed]
    public ClosureLazy|ServiceReviewFormData $reviewForm {
        get => Lazy::closure(
            fn (): ServiceReviewFormData => ServiceReviewFormData::fromServiceDraft($this->draft()),
        );
    }

    /**
     * The actions that hold the words searched for.
     */
    #[DataResolver(ReviewedActionsResolver::class)]
    public OptionalProp|ReviewedActionListData $listing;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return $this->draft()->reading->name;
    }
}
