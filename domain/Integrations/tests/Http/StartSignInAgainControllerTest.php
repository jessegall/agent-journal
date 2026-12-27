<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use Domain\Integrations\Commands\CreateIntegrationCall\CreateIntegrationCallCommand;
use Domain\Integrations\Data\ActionChoiceData;
use Domain\Integrations\Data\CreateIntegrationCallData;
use Domain\Integrations\Enums\CallOutcome;
use Domain\Integrations\Http\Controllers\StartSignInAgainController;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Tests\Support\SeedsServices;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartSignInAgainController::class)]
final class StartSignInAgainControllerTest extends EngineTestCase
{
    use SeedsServices;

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
}
