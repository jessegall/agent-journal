<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Enums\Icon;
use App\Http\Data\DialogReferenceData;
use App\Models\User;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Enums\IntegrationSource;
use Domain\Integrations\Http\Dialogs\AddIntegrationDialog;
use Domain\Integrations\Http\Dialogs\GithubProjectDialog;
use Domain\Integrations\Http\Pages\IntegrationsIndexPage;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Services\GitlabVersionControl;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Collection;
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
            'state' => IntegrationReadiness::Ready->label(),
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

    public function test_the_owner_of_the_journal_sees_every_user_s_accounts_with_whose_they_are(): void
    {
        $other = $this->newActor();
        $owner = $this->actor();
        $foreignAccount = $this->waitingAccount($other);
        $viewerAccount = $this->waitingAccount($owner);

        User::query()->whereKey($owner->actorId())->update(['is_owner' => true]);

        $line = __('integrations.account_list_item.line', [
            'recipient' => $this->app->make(ActorNameReader::class)->nameOf($other->actorId()),
            'state' => IntegrationAccount::query()->findOrFail($foreignAccount->id)->readiness()->label(),
        ]);

        $this->get('/integrations')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.total', 2)
            ->where('results.sections.1.label', 'Added')
            ->where('results.items.2.key', $viewerAccount->id)
            ->where('results.items.3.key', $foreignAccount->id)
            ->where('results.items.3.line', $line));
    }

    public function test_a_user_who_does_not_own_the_journal_sees_only_their_own_accounts(): void
    {
        $other = $this->newActor();
        $viewer = $this->actor();
        $viewerAccount = $this->waitingAccount($viewer);

        $this->waitingAccount($other);

        $landingLine = __('integrations.landing.line', [
            'connected' => 0,
            'waiting' => 1,
        ]);

        $this->get('/integrations')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1)
            ->where('results.items.0.key', $viewerAccount->id)
            ->where('landing.line', $landingLine));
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
            ->where('landing.ways.0.line', __('integrations.provider.github.line'))
            ->where('landing.ways.0.action.dialog.key', DialogReferenceData::to(GithubProjectDialog::class)->key));
    }

    public function test_the_landing_page_offers_the_same_as_the_add_integration_dialog(): void
    {
        $this->actor();

        $cards = $this->get(route('integrations.index'))->inertiaProps('landing.ways');
        $offered = array_map(
            static fn (array $card): array => [$card['title'], $card['line'], $card['icon'], $card['action']['dialog']],
            $cards,
        );

        $isTheSame = static fn (Collection $options): bool => $options->map(static fn (array $option): array => [
            $option['title'],
            $option['line'],
            $option['icon'],
            $option['dialog'],
        ])->all() == $offered;

        $this->assertCount(5, $offered);
        $this->assertDialog(route('integrations.index'), DialogReferenceData::to(
            AddIntegrationDialog::class,
        ), static fn (AssertableInertia $page) => $page->where('dialog.choice.layout.options', $isTheSame));
    }

    public function test_the_landing_page_offers_each_service_once_as_a_card(): void
    {
        $this->actor();

        $this->get(route('integrations.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.actions.primary.label', __('integrations.actions.label'))
            ->has('landing.ways', 5)
            ->where('landing.ways.1.title', GitlabVersionControl::NAME)
            ->where('landing.ways.2.title', __('integrations.git_server.name'))
            ->where('landing.ways.3.title', IntegrationSource::OpenApi->label())
            ->where('landing.ways.4.title', IntegrationSource::Mcp->label())
            ->where('landing.sections', []));
    }
}
