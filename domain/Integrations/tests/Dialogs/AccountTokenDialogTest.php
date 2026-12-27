<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Dialogs;

use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\DialogReferenceData;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Integrations\Commands\CreateIntegrationAccount\CreateIntegrationAccountCommand;
use Domain\Integrations\Commands\DeleteIntegrationAccount\DeleteIntegrationAccountCommand;
use Domain\Integrations\Data\CreateIntegrationAccountData;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Http\Dialogs\AccountTokenDialog;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(AccountTokenDialog::class)]
final class AccountTokenDialogTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsIntegrations;

    public function test_the_account_an_agent_asked_for_is_connected_by_a_user_on_its_page(): void
    {
        $this->fakeSecrets();
        $this->fakeLinear();

        $signer = $this->actor();
        $agent = $this->agentOn($this->codexAccount('Agent'));

        $waiting = $this->asActor(
            $agent->actorId,
            fn () => $this->dispatch(
                new CreateIntegrationAccountCommand(CreateIntegrationAccountData::new(provider: 'linear')),
            ),
        );

        $disconnect = ReaderActionAddress::of(DeleteIntegrationAccountCommand::class, $waiting->id);

        $this->withExceptionHandling()
            ->post($disconnect)
            ->assertSessionHasErrors(['form' => __('core.policy.read_only')]);

        $dialog = DialogReferenceData::forRecord(AccountTokenDialog::class, $waiting->id);

        $this->get(route('integrations.show', $waiting->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.menu.groups.0.items.0.label', __('integrations.token.submit')));

        $form = $this->assertDialog(route('integrations.index'), $dialog, fn (AssertableInertia $page) => $page
            ->has('dialog.tokenForm.storeHref'))['tokenForm'];

        $this->post($form['storeHref'], ['token' => 'fake-linear-key'])
            ->assertRedirect(route('integrations.show', $waiting->id));

        $account = IntegrationAccount::query()->findOrFail($waiting->id)->asResource();

        $this->assertSame($agent->actorId, $account->actorId);
        $this->assertSame($signer->actorId(), $account->ownerActorId);

        $integrationAccount = IntegrationAccount::query()->findOrFail($account->id);

        $this->assertSame(IntegrationReadiness::Ready, $integrationAccount->readiness());

        $this->assertDialogNotFound(route('integrations.index'), $dialog);

        $this->post($disconnect)->assertRedirect();
        $this->assertDatabaseMissing('integration_accounts', ['id' => $waiting->id]);
    }
}
