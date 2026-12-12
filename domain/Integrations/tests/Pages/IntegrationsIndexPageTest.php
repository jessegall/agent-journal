<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Http\Pages\IntegrationsIndexPage;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Inertia\Testing\AssertableInertia;

#[Tests(IntegrationsIndexPage::class)]
final class IntegrationsIndexPageTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_accounts_show_with_their_state(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();
        $account = $this->connectedAccount($this->actor());

        $this->get('/integrations')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('integrations/Index')
            ->where('frame.title', 'Integrations')
            ->has('results.items', 1)
            ->where('results.items.0.key', $account->id)
            ->where('results.items.0.line', self::FAKE_LOGIN));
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
            ->where('frame.actions.primary.href', route('setup.connect.github')));
    }
}
