<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Enums\Icon;
use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Enums\IntegrationSource;
use Domain\Integrations\Http\Dialogs\AddIntegrationDialog;
use Domain\Integrations\Http\Dialogs\GithubProjectDialog;
use Domain\Integrations\Http\Pages\IntegrationsIndexPage;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(IntegrationsIndexPage::class)]
final class IntegrationsIndexPageTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_accounts_show_with_their_number_login_service_mark_recipient_and_state(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $actor = $this->actor();
        $account = $this->connectedAccount($actor);
        $model = IntegrationAccount::query()->findOrFail($account->id);

        $line = __('integrations.account_list_item.line', [
            'recipient' => $this->app->make(ActorNameReader::class)->nameOf($actor->actorId()),
            'state' => IntegrationReadiness::ApprovalNeeded->label(),
        ]);

        $this->get('/integrations')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->has('results.items', 1)
            ->where('results.items.0.key', $account->id)
            ->where('results.items.0.label', $model->title())
            ->where('results.items.0.icon', Icon::Github->value)
            ->where('results.items.0.line', $line));

        $this->assertStringContainsString(self::FAKE_LOGIN, $model->title());
    }

    public function test_the_list_says_when_there_are_no_accounts(): void
    {
        $this->actor();

        $this->get('/integrations')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.isBlank', true));
    }

    public function test_the_page_and_its_empty_state_offer_connecting_github(): void
    {
        $this->actor();

        $this->get(route('integrations.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.actions.primary.dialog.key', DialogReferenceData::to(AddIntegrationDialog::class)->key)
            ->missing('frame.actions.options')
            ->where('frame.empty.title', __('integrations.empty_notice.title'))
            ->where('landing.ways.0.title', __('integrations.label'))
            ->where(
                'landing.ways.0.line',
                fn (string $line): bool => str_contains($line, __('integrations.provider.github.line')),
            )
            ->where('landing.ways.0.action.dialog.key', DialogReferenceData::to(GithubProjectDialog::class)->key));
    }

    public function test_the_landing_page_offers_each_service_once_as_a_card(): void
    {
        $this->actor();

        $this->get(route('integrations.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.actions.primary.label', __('integrations.actions.label'))
            ->has('landing.ways', 3)
            ->where('landing.ways.1.title', IntegrationSource::OpenApi->label())
            ->where('landing.ways.2.title', IntegrationSource::Mcp->label())
            ->where('landing.sections', []));
    }
}
