<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use App\Engine\Options\None;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Data\CreateIntegrationAccountData;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Http\Pages\IntegrationTokenPage;
use Domain\Integrations\IntegrationsApi;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Inertia\Testing\AssertableInertia;

#[PageTest(IntegrationTokenPage::class)]
final class IntegrationTokenPageTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_person_connects_a_new_linear_account_with_a_key_and_its_reads_are_ready(): void
    {
        $this->fakeSecrets();
        $this->fakeLinear();

        $actor = $this->actor();

        $this->get(route('integrations.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('landing.ways.1.action.href', route('integrations.token', ['provider' => 'linear'])));

        $form = $this->get(route('integrations.token', ['provider' => 'linear']))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('dialog/Index')
                ->where('tokenForm.reads.0.text', str_contains(?, 'issues')))
            ->inertiaProps('tokenForm');

        $this->post($form['storeHref'], ['token' => 'fake-linear-key'])->assertRedirect();

        $account = IntegrationAccount::query()->forActor($actor->getKey())->forProvider('linear')->firstOrFail();

        $this->assertSame(self::LINEAR_LOGIN, $account->login->get());
        $integrationAccount = IntegrationAccount::query()->findOrFail($account->id);
        $this->assertSame(IntegrationReadiness::Ready, $integrationAccount->readiness());
    }

    public function test_the_account_an_agent_asked_for_is_connected_by_a_person_on_its_page(): void
    {
        $this->fakeSecrets();
        $this->fakeLinear();

        $agent = $this->newActor();
        $data = new CreateIntegrationAccountData('linear', None::create());
        $waiting = $this->asActor($agent, fn () => $this->domain(IntegrationsApi::class)->create($data));

        $this->actor();

        $address = route('integrations.token', ['provider' => 'linear', 'integration' => $waiting->id]);

        $this->get(route('integrations.show', $waiting->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.menu.groups.0.items.0.label', __('integrations.token.submit')));

        $form = $this->get($address)->inertiaProps('tokenForm');

        $this->post($form['storeHref'], ['token' => 'fake-linear-key'])
            ->assertRedirect(route('integrations.show', $waiting->id));

        $account = $this->domain(IntegrationsApi::class)->findOrFail($waiting->id);

        $this->assertSame($agent->getKey(), $account->actorId);
        $integrationAccount = IntegrationAccount::query()->findOrFail($account->id);
        $this->assertSame(IntegrationReadiness::Ready, $integrationAccount->readiness());

        $this->withExceptionHandling()->get($address)->assertNotFound();
    }

    public function test_an_unsigned_form_and_githubs_own_flow_are_refused(): void
    {
        $this->fakeSecrets();
        $this->fakeLinear();

        $this->actor();

        $unsigned = route('integrations.token.store', ['provider' => 'linear', 'approval' => 'x']);

        $this->withExceptionHandling()->post($unsigned, ['token' => 'fake-linear-key'])->assertForbidden();
        $this->withExceptionHandling()->get(route('integrations.token', ['provider' => 'github']))->assertNotFound();

        $this->assertDatabaseMissing('integration_accounts', ['provider' => 'linear']);
    }
}
