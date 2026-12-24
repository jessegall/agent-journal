<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Support;

use App\Http\Data\DialogReferenceData;
use App\Http\Dialogs\StepDialog;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Http\Dialogs\ChangeReviewDialog;
use Domain\Integrations\Http\Dialogs\ProposalReadingDialog;
use Domain\Integrations\Http\Dialogs\ProposalReviewDialog;
use Domain\Integrations\Http\Dialogs\ServiceReviewDialog;
use Domain\Integrations\Http\Dialogs\ServiceSignInDialog;

/**
 * The dialog of each step between reading a service and saving it.
 */
final class ServiceStep
{
    /**
     * Reading the address an agent gave, signing in, or straight to the review of a service that needs no other sign-in
     * than it has.
     */
    public static function firstOf(ServiceDraftData $draft): DialogReferenceData
    {
        if ($draft->reading->isUnread()) {
            return DialogReferenceData::forRecord(ProposalReadingDialog::class, $draft->id);
        }

        if ($draft->isReadyForReview()) {
            return self::reviewOf($draft);
        }

        return DialogReferenceData::forRecord(ServiceSignInDialog::class, $draft->id);
    }

    /**
     * The review of what an agent proposed, or of a service the user adds.
     */
    public static function reviewOf(ServiceDraftData $draft): DialogReferenceData
    {
        return DialogReferenceData::forRecord(self::reviewDialogOf($draft), $draft->id);
    }

    /**
     * The review of a change to an integration, of a new one an agent proposes, or of a service the user adds.
     *
     * @param  ServiceDraftData  $draft
     * @return class-string<StepDialog>
     */
    private static function reviewDialogOf(ServiceDraftData $draft): string
    {
        if ($draft->isChange()) {
            return ChangeReviewDialog::class;
        }

        if ($draft->proposalId->isDefined()) {
            return ProposalReviewDialog::class;
        }

        return ServiceReviewDialog::class;
    }
}
