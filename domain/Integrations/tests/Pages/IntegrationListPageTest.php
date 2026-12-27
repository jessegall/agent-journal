<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use Domain\Integrations\Http\Pages\IntegrationListPage;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(IntegrationListPage::class)]
final class IntegrationListPageTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_viewers_approved_account_shows_its_list_under_a_line_back_to_the_account(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $account = $this->connectedAccount($this->actor());

        $address = route('integrations.list', [
            'integration' => $account->id,
            'tool' => 'repositories',
        ]);

        $this->get(route('integrations.show', $account->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.sections.0.lines.0.href', $address));

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('breadcrumbs.0.href', route('integrations.index'))
            ->where('breadcrumbs.1.href', route('integrations.show', $account->id))
            ->where('reader.sections.0.lines.0.href', route('integrations.show', $account->id))
            ->where('reader.sections.1.lines.0.text', self::READABLE_REPOSITORY)
            ->where('reader.sections.1.lines.1.text', 'octo-test/notes'));
    }

    public function test_reads_waiting_for_approval_say_so_without_asking_the_service(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $account = $this->accountAwaitingApproval($this->actor());

        Http::fake();

        $uri = route('integrations.list', [
            'integration' => $account->id,
            'tool' => 'repositories',
        ]);

        $this->get($uri)
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('reader.facts.0', __('integrations.not_ready.approval_needed')));

        Http::assertNothingSent();
    }

    public function test_another_users_account_or_a_list_not_shown_on_pages_is_not_found(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $account = $this->connectedAccount($this->newActor());

        $this->actor();

        $this->withExceptionHandling()->get(route('integrations.list', [
            'integration' => $account->id,
            'tool' => 'repositories',
        ]))
            ->assertNotFound();

        $this->withExceptionHandling()->get(route('integrations.list', [
            'integration' => $account->id,
            'tool' => 'issues',
        ]))
            ->assertNotFound();
    }
}
