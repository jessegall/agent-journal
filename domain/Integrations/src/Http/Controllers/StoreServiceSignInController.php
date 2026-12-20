<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Http\Data\DialogReferenceData;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Integrations\Data\SavedSignInData;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Data\SignInChoiceData;
use Domain\Integrations\Exceptions\ServiceDraftRefused;
use Domain\Integrations\Http\Dialogs\ServiceReviewDialog;
use Domain\Integrations\Http\Requests\StoreServiceSignInRequest;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ServiceDraftCache;
use Domain\Integrations\Support\ServiceReader;
use Domain\Integrations\Support\SignInSeal;
use Illuminate\Http\RedirectResponse;

/**
 * Keeps how a service signs in until it is saved, and reads the tools of a server that wanted the sign-in first.
 */
final readonly class StoreServiceSignInController
{
    public function __construct(
        private ServiceDraftCache $drafts,
        private ServiceReader $services,
        private SignInSeal $signIns,
        private PageActionResponder $responses,
    ) {}

    /**
     * Goes on to the review with the way and values that were typed, or without a new sign-in.
     */
    public function __invoke(StoreServiceSignInRequest $request, string $draft): RedirectResponse
    {
        $kept = $this->drafts->get($draft);
        $choice = $kept->reading->signIn($request->string('choice')->toString());

        $signedIn = $choice
            ->map(static fn (SignInChoiceData $way): ServiceDraftData => $kept->withSignIn(
                $way->key,
                $request->signIn($way),
            ))
            ->getOrCall(fn (): ServiceDraftData => $this->withoutNewSignIn($kept));

        if ($signedIn->waitsForTools()) {
            $signIn = $signedIn->signIn->getOrCall(fn (): SavedSignInData => $this->savedSignInOf($kept->accountId));
            $signedIn = $this->services->withTools($signedIn, $signIn);
        }

        $this->drafts->keep($signedIn);

        return $this->responses->backWithDialog(DialogReferenceData::forRecord(ServiceReviewDialog::class, $draft));
    }

    /**
     * The draft that keeps the sign-in of the account it replaces, when that still fits; otherwise one without.
     */
    private function withoutNewSignIn(ServiceDraftData $draft): ServiceDraftData
    {
        if (! $draft->isReplacement) {
            return $draft->withoutSignIn();
        }

        $account = IntegrationAccount::query()->findOrFail($draft->accountId);

        return $draft->keepingSignInOf($account->describedDefinition());
    }

    /**
     * The sign-in the account holds.
     *
     * @param  string  $accountId
     * @return SavedSignInData
     *
     * @throws ServiceDraftRefused when it has none
     */
    private function savedSignInOf(string $accountId): SavedSignInData
    {
        $account = IntegrationAccount::query()->findOrFail($accountId);
        $reference = $account->secret_reference->getOrThrow(ServiceDraftRefused::signInMissing());

        return $this->signIns->open($reference, $account->secretOwner());
    }
}
