<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Dialogs;

use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Http\Dialogs\ReadApprovalDialog;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ReadApprovalDialog::class)]
final class ReadApprovalDialogTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_page_names_each_read_and_its_signed_address_approves_them_with_a_fresh_token(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $account = $this->accountAwaitingApproval($this->actor());
        $url = route('integrations.index');

        $dialog = DialogReferenceData::forRecord(
            ReadApprovalDialog::class,
            $account->id,
        );

        $approval = $this->assertDialog($url, $dialog, fn (AssertableInertia $page) => $page
            ->where('dialog.tokenForm.reads.0.line', $this->repositoriesPurpose()));

        $this->post($approval['tokenForm']['storeHref'], ['token' => 'fake-token-for-tests'])
            ->assertRedirect(route('integrations.show', $account->id));

        $integrationAccount = IntegrationAccount::query()->findOrFail($account->id);

        $readiness = $integrationAccount->readiness();

        $this->assertSame(IntegrationReadiness::Ready, $readiness);

    }

    public function test_an_account_in_use_takes_a_new_token_in_the_place_of_the_saved_one(): void
    {
        $secrets = $this->fakeSecrets();

        $this->fakeGithub();

        $account = $this->connectedAccount($this->actor());
        $before = IntegrationAccount::query()->findOrFail($account->id)->secret_reference->get();
        $dialog = DialogReferenceData::forRecord(ReadApprovalDialog::class, $account->id);

        $shown = $this->assertDialog(route('integrations.index'), $dialog, fn (AssertableInertia $page) => $page
            ->where('dialog.dialogTitle', __('integrations.new_token.title')));

        $this->post($shown['tokenForm']['storeHref'], ['token' => 'a-new-fake-token'])
            ->assertRedirect(route('integrations.show', $account->id));

        $after = IntegrationAccount::query()->findOrFail($account->id)->secret_reference->get();

        $this->assertNotSame($before, $after);
        $this->assertSame(1, $secrets->count());
    }

    public function test_an_address_without_its_signature_approves_nothing(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $account = $this->accountAwaitingApproval($this->actor());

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

    public function test_somebody_who_does_not_manage_the_account_gets_no_dialog_and_no_approval_with_a_signed_address(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $owner = $this->actor();
        $account = $this->accountAwaitingApproval($owner);
        $dialog = DialogReferenceData::forRecord(ReadApprovalDialog::class, $account->id);

        $approval = $this->assertDialog(route('integrations.index'), $dialog, static fn (
            AssertableInertia $page,
        ) => $page
            ->has('dialog.tokenForm.storeHref'));

        $this->actor();

        $this->assertDialogNotFound(route('integrations.index'), $dialog);
        $this->post($approval['tokenForm']['storeHref'], ['token' => self::FAKE_TOKEN])->assertNotFound();

        $readiness = IntegrationAccount::query()->findOrFail($account->id)->readiness();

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
