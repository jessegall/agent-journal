<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Http\Pages\IntegrationApprovePage;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Inertia\Testing\AssertableInertia;

#[PageTest(IntegrationApprovePage::class)]
final class IntegrationApprovePageTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_page_names_each_read_and_its_signed_address_approves_them_with_a_fresh_token(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $account = $this->connectedAccount($this->actor());

        $approval = $this->get(
            route('integrations.approve', $account->id),
        )->assertInertia(fn (AssertableInertia $page) => $page
            ->component('dialog/Index')
            ->where('dialog.closeHref', route('integrations.show', $account->id))
            ->where('tokenForm.reads.0.line', $this->repositoriesPurpose()))
            ->inertiaProps('tokenForm');

        $this->post($approval['storeHref'], ['token' => 'fake-token-for-tests'])
            ->assertRedirect(route('integrations.show', $account->id));

        $integrationAccount = IntegrationAccount::query()->findOrFail($account->id);

        $readiness = $integrationAccount->readiness();

        $this->assertSame(IntegrationReadiness::Ready, $readiness);

        $this->withExceptionHandling()->get(route('integrations.approve', $account->id))->assertNotFound();
    }

    public function test_an_address_without_its_signature_approves_nothing(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $account = $this->connectedAccount($this->actor());

        $address = route('integrations.approve.store', [
            'integration' => $account->id,
            'approval' => 'x',
            'previous' => 'none',
        ]);

        $this->withExceptionHandling()->post($address, ['token' => 'fake-token-for-tests'])->assertForbidden();

        $integrationAccount = IntegrationAccount::query()->findOrFail($account->id);

        $readiness = $integrationAccount->readiness();

        $this->assertSame(IntegrationReadiness::ApprovalNeeded, $readiness);
    }

    /**
     * What the shipped GitHub file says its repository list is for.
     */
    private function repositoriesPurpose(): string
    {
        return $this->app->make(IntegrationRegistry::class)->find('github')->get()->tools[0]->purpose;
    }
}
