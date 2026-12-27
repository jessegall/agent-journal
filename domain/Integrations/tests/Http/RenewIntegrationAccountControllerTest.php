<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Http\Controllers\RenewIntegrationAccountController;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\URL;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RenewIntegrationAccountController::class)]
final class RenewIntegrationAccountControllerTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_an_address_without_its_signature_approves_nothing(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $account = $this->accountAwaitingApproval($this->actor());

        $address = route('integrations.approve.store', [
            'integration' => $account->id,
            'approval' => 'x',
        ]);

        $this->withExceptionHandling()->post($address, ['token' => 'fake-token-for-tests'])->assertForbidden();

        $integrationAccount = IntegrationAccount::query()->findOrFail($account->id);

        $readiness = $integrationAccount->readiness();

        $this->assertSame(IntegrationReadiness::ApprovalNeeded, $readiness);
    }

    public function test_its_owner_approves_the_account_with_a_fresh_token_and_nobody_else_does(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $owner = $this->actor();
        $connected = $this->accountAwaitingApproval($owner);
        $account = IntegrationAccount::query()->findOrFail($connected->id);

        $address = URL::temporarySignedRoute('integrations.approve.store', now()->addMinute(), [
            'integration' => $connected->id,
            'approval' => $account->service()->readsHash(),
        ]);

        $form = ['token' => 'fake-token-for-tests'];

        $this->withExceptionHandling()->actingAs($this->newActor());
        $this->post($address, $form)->assertNotFound();

        $this->assertSame(IntegrationReadiness::ApprovalNeeded, $account->refresh()->readiness());

        $this->actingAs($owner);

        $this->post($address, $form)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('integrations.show', $connected->id));

        $this->assertSame(IntegrationReadiness::Ready, $account->refresh()->readiness());
    }
}
