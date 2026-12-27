<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Data;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use Domain\Integrations\Data\IntegrationAccountActionsData;
use Domain\Integrations\Http\Dialogs\ReadApprovalDialog;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(IntegrationAccountActionsData::class)]
final class IntegrationAccountActionsDataTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_connected_account_offers_approve_reads_and_clone_and_disconnect_last_naming_who_it_is_for(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $actor = $this->actor();
        $account = IntegrationAccount::query()->findOrFail($this->accountAwaitingApproval($actor)->id);
        $recipient = $this->app->make(ActorNameReader::class)->nameOf($actor->actorId());

        $actions = IntegrationAccountActionsData::from($account);

        $this->assertSame($account->id, $actions->primaryActions[0]->dialog->get()->recordId->get());
        $this->assertNotSame([], $actions->forms);
        $this->assertSame(__('integrations.form.disconnect'), $actions->delete->get()->label);
        $this->assertStringContainsString($recipient, $actions->delete->get()->confirm->get());
        $this->assertTrue($actions->delete->get()->isDangerous);
    }

    public function test_an_account_github_no_longer_grants_stays_visible_and_disconnectable_but_unused(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $account = IntegrationAccount::query()->findOrFail($this->connectedAccount($this->actor())->id);

        $this->connectGithubInAnotherWay();

        $actions = IntegrationAccountActionsData::from($account);
        $reader = $account->toRecordReader();

        $this->assertSame(['Rename octo-test'], array_column($actions->forms, 'title'));
        $this->assertTrue($actions->delete->isDefined());
        $this->assertFalse($account->canClone());
        $this->assertContains(__('integrations.account.unavailable'), $reader->facts);
    }

    public function test_the_owner_alone_is_offered_to_approve_and_disconnect(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $owner = $this->actor();
        $account = IntegrationAccount::query()->findOrFail($this->accountAwaitingApproval($owner)->id);
        $approve = DialogReferenceData::forRecord(ReadApprovalDialog::class, $account->id);

        $this->assertTrue(self::offers(IntegrationAccountActionsData::from($account), $approve));

        $this->actor();

        $actions = IntegrationAccountActionsData::from($account);

        $this->assertFalse(self::offers($actions, $approve));
        $this->assertTrue($actions->delete->isEmpty());
    }

    /**
     * Whether one of the leading actions opens the dialog.
     */
    private static function offers(IntegrationAccountActionsData $actions, DialogReferenceData $dialog): bool
    {
        $opens = static fn (DialogReferenceData $opened): bool => $opened->key === $dialog->key;

        return array_any(
            $actions->primaryActions,
            static fn (PageActionData $action): bool => $action->dialog->filter($opens)->isDefined(),
        );
    }
}
