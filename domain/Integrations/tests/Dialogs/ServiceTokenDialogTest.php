<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Dialogs;

use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Http\Dialogs\ServiceTokenDialog;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ServiceTokenDialog::class)]
final class ServiceTokenDialogTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_user_connects_a_new_linear_account_with_a_key_and_its_reads_are_ready(): void
    {
        $this->fakeSecrets();
        $this->fakeLinear();

        $actor = $this->actor();

        $dialog = DialogReferenceData::forRecord(ServiceTokenDialog::class, 'linear');

        $this->get(route('integrations.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('landing.ways.1.action.dialog.key', $dialog->key)
            ->where('landing.ways.1.action.dialog.recordId', 'linear'));

        $form = $this->assertDialog(route('integrations.index'), $dialog, fn (AssertableInertia $page) => $page
            ->has('dialog.tokenForm.reads.0.text'))['tokenForm'];

        $this->post($form['storeHref'], ['token' => 'fake-linear-key'])->assertRedirect();

        $account = IntegrationAccount::query()->forActor($actor->actorId())->forProvider('linear')->firstOrFail();

        $this->assertSame(self::LINEAR_LOGIN, $account->login->get());

        $integrationAccount = IntegrationAccount::query()->findOrFail($account->id);

        $this->assertSame(IntegrationReadiness::Ready, $integrationAccount->readiness());
    }

    public function test_an_unsigned_form_and_githubs_own_flow_are_refused(): void
    {
        $this->fakeSecrets();
        $this->fakeLinear();

        $this->actor();

        $unsigned = route('integrations.token.store', [
            'provider' => 'linear',
            'approval' => 'x',
        ]);

        $this->withExceptionHandling()->post($unsigned, ['token' => 'fake-linear-key'])->assertForbidden();

        $this->assertDialogNotFound(
            route('integrations.index'),
            DialogReferenceData::forRecord(ServiceTokenDialog::class, 'github'),
        );

        $this->assertDatabaseMissing('integration_accounts', ['provider' => 'linear']);
    }
}
