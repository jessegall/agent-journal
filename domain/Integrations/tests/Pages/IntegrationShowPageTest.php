<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Http\Data\DialogReferenceData;
use App\Http\Enums\IconStatus;
use Closure;
use Domain\Integrations\Commands\RequestUpdateUse\RequestUpdateUseCommand;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Http\Dialogs\GithubRepositoriesDialog;
use Domain\Integrations\Http\Pages\IntegrationShowPage;
use Domain\Integrations\Support\ServiceSwitchReader;
use Domain\Integrations\Tests\Support\PlaysPrivateJournal;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Bus;
use Illuminate\Testing\Fluent\AssertableJson;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\OpensRecordMenus;

#[TestSubject(IntegrationShowPage::class)]
final class IntegrationShowPageTest extends EngineTestCase
{
    use OpensRecordMenus;
    use PlaysPrivateJournal;

    public function test_a_waiting_account_shows_the_line_that_connects_it(): void
    {
        $account = $this->waitingAccount($this->actor());
        $code = $this->codeOf($account->id);

        $this->get("/integrations/{$account->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('selectedKey', $account->id)
            ->where('detail.component.path', 'components/reader/AccountReader')
            ->missing('reader.state')
            ->where('reader.fields.0.value', static fn (string $value): bool => str_contains($value, $code))
            ->where('reader.contextMenu.mark', $this->opensMenu(
                static fn (AssertableJson $menu): AssertableJson => $menu
                    ->where('groups.2.items.0.label', __('integrations.form.disconnect'))
            )));
    }

    public function test_a_connected_account_shows_its_login_and_its_imports(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->agentsDisk();

        $actor = $this->actor();
        $account = $this->accountAwaitingApproval($actor);
        $data = $this->importData();

        $this->imported($account->id, $data);

        $this->get("/integrations/{$account->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('reader.state')
            ->where('reader.fields.0.value', self::FAKE_LOGIN)
            ->where(
                'reader.fields',
                fn (Collection $fields): bool => $fields->contains(
                    'value',
                    IntegrationReadiness::ApprovalNeeded->label(),
                ),
            )
            ->where('reader.contextMenu.mark', $this->opensMenu(
                static fn (AssertableJson $menu): AssertableJson => $menu
                    ->where('groups.0.items.0.label', __('integrations.approve.action'))
                    ->where('groups.0.items.1.label', __('integrations.form.clone'))
            ))
            ->where('recordAdditions.sections.0.title', 'Imports')
            ->where('recordAdditions.sections.0.lines.0.text', self::READABLE_REPOSITORY)
            ->where('recordAdditions.sections.0.lines.0.note', __('integrations.import_line.coming')));
    }

    public function test_clone_repository_opens_the_list_of_what_the_account_reads(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $account = $this->connectedAccount($this->actor());
        $address = route('integrations.show', $account->id);
        $menu = Arr::dot($this->menuOn($this->get($address)));
        $chosen = route('setup.connect.github.account.choose', $account->id);

        $this->assertContains($chosen, $menu);

        $this->from($address)
            ->post($chosen)
            ->assertRedirect($address)
            ->assertInertiaFlash('dialog.key', DialogReferenceData::to(GithubRepositoriesDialog::class)->key);
    }

    public function test_an_owner_chooses_at_their_account_whether_updates_use_it(): void
    {
        $this->playJournalRepository(true, self::FAKE_TOKEN);

        $owner = $this->makeOwner($this->actor());
        $account = $this->connectedAccount($owner);
        $address = route('integrations.show', $account->id);

        $this->dispatch(new RequestUpdateUseCommand($account->id));

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('chats.updates.isRequested', true)
            ->where('chats.updates.isOn', false)
            ->where('results.items', self::hasStatus($account->id, IconStatus::Waiting)));

        $yes = $this->get($address)->inertiaProps('chats.updates.choices.1.href');

        $this->from($address)->post($yes)->assertRedirect($address);

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('chats.updates.isRequested', false)
            ->where('chats.updates.isOn', true)
            ->where('results.items', self::hasStatus($account->id, IconStatus::Open)));
    }

    public function test_an_account_without_a_request_shows_nothing_on_updates(): void
    {
        $this->playJournalRepository();

        $account = $this->connectedAccount($this->makeOwner($this->actor()));

        $this->get(route('integrations.show', $account->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('chats.updates', null)
            ->where('chats.notice', null));
    }

    public function test_the_page_says_that_github_is_off_for_the_whole_journal(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $account = $this->connectedAccount($this->actor());

        $this->dispatch(new UpdateSettingCommand(ServiceSwitchReader::GITHUB, false));

        $this->get(route('integrations.show', $account->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('chats.notice', __('integrations.service_off')));
    }

    public function test_an_unknown_account_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/integrations/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }

    public function test_another_user_opens_the_account_and_its_lists(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $account = $this->connectedAccount($this->actor());

        $this->actor();

        $this->get(route('integrations.show', $account->id))->assertOk();
        $this->get(route('integrations.list', [$account->id, 'repositories']))->assertOk();
    }

    /**
     * Whether the item of the account in the list shows the status.
     *
     * @param  string  $accountId
     * @param  IconStatus  $status
     * @return Closure(Collection<int, array<string, mixed>>): bool
     */
    private static function hasStatus(string $accountId, IconStatus $status): Closure
    {
        return static fn (Collection $items): bool => $items->firstWhere('key', $accountId)['iconStatus']
            === $status->value;
    }
}
