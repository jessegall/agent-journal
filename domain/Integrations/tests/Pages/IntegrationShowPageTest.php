<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Http\Pages\IntegrationShowPage;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Bus;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(IntegrationShowPage::class)]
final class IntegrationShowPageTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_waiting_account_shows_the_line_that_connects_it(): void
    {
        $account = $this->waitingAccount($this->actor());
        $code = $this->codeOf($account->id);

        $this->get("/integrations/{$account->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('selectedKey', $account->id)
            ->where('frame.slotComponent.path', 'components/reader/RecordReader')
            ->missing('reader.state')
            ->where('reader.fields.0.value', static fn (string $value): bool => str_contains($value, $code))
            ->where('reader.menu.groups.2.items.0.label', __('integrations.form.disconnect')));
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

        $this->dispatch(new CreateRepositoryImportCommand($account->id, $data));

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
            ->where('reader.menu.groups.0.items.0.label', __('integrations.approve.action'))
            ->where('reader.menu.groups.0.items.1.label', __('integrations.form.clone'))
            ->where('reader.sections.0.title', 'Imports')
            ->where('reader.sections.0.lines.0.text', self::READABLE_REPOSITORY)
            ->where('reader.sections.0.lines.0.note', 'waiting'));
    }

    public function test_the_clone_form_imports_the_repository_it_sends(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->agentsDisk();

        $actor = $this->actor();
        $account = $this->connectedAccount($actor);
        $forms = $this->get("/integrations/{$account->id}")->inertiaProps('reader.menu.forms');

        $clone = array_find(
            $forms,
            static fn (array $form): bool => $form['dialog']['key'] === DialogReferenceData::to(
                CreateRepositoryImportCommand::class,
            )->key,
        );

        $values = $this->importData()->toArray();

        $this->from("/integrations/{$account->id}")
            ->post($clone['url'], $values)
            ->assertRedirect("/integrations/{$account->id}");

        $this->assertDatabaseHas('repository_imports', [
            'account_id' => $account->id,
            'repository' => self::READABLE_REPOSITORY,
        ]);
    }

    public function test_an_unknown_account_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/integrations/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }

    public function test_everybody_sees_the_same_summary_and_the_receiver_alone_opens_its_lists(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $receiver = $this->actor();
        $account = $this->connectedAccount($receiver);
        $listed = $this->readerOf($account->id);

        $this->actor();

        $other = $this->readerOf($account->id);

        $this->assertSame($listed['title'], $other['title']);
        $this->assertSame($listed['fields'], $other['fields']);

        $this->withExceptionHandling()
            ->get(route('integrations.list', [$account->id, 'repositories']))
            ->assertNotFound();
    }

    /**
     * What the page shows of the account.
     *
     * @param  string  $accountId
     * @return array<string, mixed>
     */
    private function readerOf(string $accountId): array
    {
        return $this->get(route('integrations.show', $accountId))->inertiaProps('reader');
    }
}
