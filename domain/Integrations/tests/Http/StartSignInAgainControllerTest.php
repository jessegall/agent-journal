<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use Domain\Integrations\Commands\CreateIntegrationCall\CreateIntegrationCallCommand;
use Domain\Integrations\Data\ActionChoiceData;
use Domain\Integrations\Data\CreateIntegrationCallData;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Enums\CallOutcome;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Http\Controllers\StartSignInAgainController;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\SignInRenewer;
use Domain\Integrations\Tests\Support\SeedsServices;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(SignInRenewer::class)]
#[Tests(StartSignInAgainController::class)]
final class StartSignInAgainControllerTest extends EngineTestCase
{
    use SeedsServices;

    public function test_the_key_is_tried_first_and_a_refused_one_is_not_saved(): void
    {
        $secrets = $this->fakeSecrets();
        $account = $this->refusedAccount();
        $previous = $account->secret_reference->get();

        Http::fakeSequence()->push('', 401)->push(['is' => 'up']);

        $this->withExceptionHandling();

        $draft = $this->startSignIn($account);

        $this->signIn($draft)->assertSessionHasErrors([
            'values' => __('integrations.service_draft_refused.sign_in_refused', ['host' => 'api.weather.example']),
        ]);

        $this->assertSame($previous, $account->fresh()->secret_reference->get());
        $this->assertSame(IntegrationReadiness::SignInRefused, $account->fresh()->readiness());

        $this->signIn($draft)->assertSessionHasNoErrors();

        $signedIn = $account->fresh();

        $this->assertNotSame($previous, $signedIn->secret_reference->get());
        $this->assertSame(IntegrationReadiness::Connected, $signedIn->readiness());
        $this->assertSame(1, $this->serviceOf($signedIn)->version);
        $this->assertFalse($secrets->holds($previous));
        Http::assertSentCount(2);

        Http::assertSent(static fn (Request $request): bool => (
            $request->url() === self::WEATHER_URL.'/status'
                && $request->hasHeader('Authorization', 'Bearer another-key')
        ));
    }

    public function test_a_service_without_an_action_to_try_takes_the_key_as_it_is(): void
    {
        $this->fakeSecrets();

        Http::fake();

        $account = $this->refuseKeyOf($this->weatherAccount($this->actor()));

        $this->signIn($this->startSignIn($account))->assertSessionHasNoErrors();

        $this->assertSame(IntegrationReadiness::Connected, $account->fresh()->readiness());

        Http::assertNothingSent();
    }

    public function test_only_the_owner_signs_in_again(): void
    {
        $this->fakeSecrets();

        $account = $this->refusedAccount();

        $this->withExceptionHandling();

        $this->actingAs($this->newActor());

        $this->post(route('integrations.sign-in-again', $account->id))->assertNotFound();
    }

    /**
     * A weather service with an action that takes nothing, whose key was refused.
     */
    private function refusedAccount(): IntegrationAccount
    {
        $specification = json_decode($this->weatherSpecification(), true, flags: JSON_THROW_ON_ERROR);

        $specification['paths']['/status'] = ['get' => [
            'operationId' => 'status',
            'summary' => 'Read the status',
        ]];

        $account = $this->weatherAccount($this->actor());
        $draft = $this->weatherDraft(json_encode($specification, JSON_THROW_ON_ERROR));
        $service = $draft->toService('Weather', ActionChoiceData::from(['isAll' => true]));

        $described = $this->serviceOf($account);

        $described->definition = $service->definition;

        $described->save();

        return $this->refuseKeyOf($account);
    }

    /**
     * The account after its service refused the key it has.
     */
    private function refuseKeyOf(IntegrationAccount $account): IntegrationAccount
    {
        $data = CreateIntegrationCallData::new(
            $account->actor_id,
            'Read the forecast',
            CallOutcome::Refused,
            isSignInRefused: true,
        );

        $this->dispatch(new CreateIntegrationCallCommand($account->id, $data));

        return $account->fresh();
    }

    /**
     * Presses Sign in on the page of the account.
     */
    private function startSignIn(IntegrationAccount $account): ServiceDraftData
    {
        $drafts = $this->drafts();

        $this->post(route('integrations.sign-in-again', $account->id))->assertSessionHasNoErrors();

        return $drafts->get($this->openedDialogRecord());
    }

    /**
     * Fills in another key.
     *
     * @param  ServiceDraftData  $draft
     * @return TestResponse<Response>
     */
    private function signIn(ServiceDraftData $draft): TestResponse
    {
        return $this->post(route('integrations.services.sign-in', $draft->id), [
            'choice' => $draft->reading->signIns[0]->key,
            'values' => ['key' => 'another-key'],
        ]);
    }
}
