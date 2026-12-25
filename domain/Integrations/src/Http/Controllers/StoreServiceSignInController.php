<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Integrations\Data\SavedSignInData;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Data\SignInChoiceData;
use Domain\Integrations\Exceptions\ServiceDraftRefused;
use Domain\Integrations\Http\Requests\StoreServiceSignInRequest;
use Domain\Integrations\Http\Support\ServiceStep;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\LinkedKeyReader;
use Domain\Integrations\Support\ServiceDraftCache;
use Domain\Integrations\Support\ServiceReader;
use Domain\Integrations\Support\SignInRenewer;
use Domain\Integrations\Support\SignInSeal;
use Domain\Integrations\Support\UserAccess;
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
        private SignInRenewer $renewer,
        private LinkedKeyReader $keys,
        private PageActionResponder $responses,
        private CurrentActor $current,
        private UserAccess $access,
    ) {}

    /**
     * Goes on to the review with the way and values that were typed, or without a new sign-in; one that only signs in
     * again ends here.
     */
    public function __invoke(StoreServiceSignInRequest $request, string $draft): RedirectResponse
    {
        $kept = $this->drafts->get($draft);
        $choice = $kept->reading->signIn($request->string('choice')->toString());

        $signedIn = $choice
            ->map(fn (SignInChoiceData $way): ServiceDraftData => $kept->withSignIn(
                $way->key,
                $this->signInOf($request, $way),
            ))
            ->getOrCall(fn (): ServiceDraftData => $this->withoutNewSignIn($kept));

        if ($signedIn->isSignInOnly) {
            return $this->signInAgain($signedIn);
        }

        if ($signedIn->waitsForTools()) {
            $signIn = $signedIn->signIn->getOrCall(fn (): SavedSignInData => $this->savedSignInOf($signedIn));
            $signedIn = $this->services->withTools($signedIn, $signIn);
        }

        $this->drafts->keep($signedIn);

        return $this->responses->backWithDialog(ServiceStep::reviewOf($signedIn));
    }

    /**
     * What was typed or chosen for the way.
     *
     * @param  StoreServiceSignInRequest  $request
     * @param  SignInChoiceData  $way
     * @return SavedSignInData
     *
     * @throws ServiceDraftRefused when a saved key is gone, or cannot be sent
     */
    private function signInOf(StoreServiceSignInRequest $request, SignInChoiceData $way): SavedSignInData
    {
        $signIn = $request->signIn($way, $this->current->actor()->actorId());

        $this->keys->assertUsable($signIn);

        return $signIn;
    }

    /**
     * Gives the account the new sign-in once its service took it, and closes the form.
     */
    private function signInAgain(ServiceDraftData $draft): RedirectResponse
    {
        $service = DescribedService::ofAccount($draft->accountId);

        $this->renewer->renew($service, $draft->signIn->getOrThrow(ServiceDraftRefused::signInMissing()));

        $this->drafts->forget($draft->id);

        return $this->responses->back();
    }

    /**
     * The draft that keeps the sign-in of the account it replaces, when that still fits; otherwise one without.
     */
    private function withoutNewSignIn(ServiceDraftData $draft): ServiceDraftData
    {
        if (! $draft->isReplacement) {
            return $draft->withoutSignIn();
        }

        return $draft->keepingSignInOf(DescribedService::ofAccount($draft->accountId)->definition);
    }

    /**
     * The sign-in of the account the draft replaces, for the server of the draft.
     *
     * @param  ServiceDraftData  $draft
     * @return SavedSignInData
     *
     * @throws ServiceDraftRefused when it has none
     */
    private function savedSignInOf(ServiceDraftData $draft): SavedSignInData
    {
        $account = IntegrationAccount::query()->findOrFail($draft->accountId);
        $permit = $this->access->permitFor($this->current->actor(), $account);

        throw_if($permit->reference->isEmpty(), ServiceDraftRefused::signInMissing());

        return $this->signIns->open($permit, (string) parse_url($draft->destination(), PHP_URL_HOST));
    }
}
