<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Support;

use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Http\Dialogs\ProposalReviewDialog;
use Domain\Integrations\Http\Dialogs\ServiceReviewDialog;
use Domain\Integrations\Http\Dialogs\ServiceSignInDialog;

/**
 * The dialog of each step between reading a service and saving it.
 */
final class ServiceStep
{
    /**
     * Signing in, or straight to the review of a service without a sign-in.
     */
    public static function firstOf(ServiceDraftData $draft): DialogReferenceData
    {
        if ($draft->reading->signIns === []) {
            return self::reviewOf($draft);
        }

        return DialogReferenceData::forRecord(ServiceSignInDialog::class, $draft->id);
    }

    /**
     * The review of what an agent proposed, or of a service the user adds.
     */
    public static function reviewOf(ServiceDraftData $draft): DialogReferenceData
    {
        $review = $draft->proposalId->isDefined() ? ProposalReviewDialog::class : ServiceReviewDialog::class;

        return DialogReferenceData::forRecord($review, $draft->id);
    }
}
