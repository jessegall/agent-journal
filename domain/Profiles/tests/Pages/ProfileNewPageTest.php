<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Pages;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Profiles\Http\Pages\ProfileNewPage;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProfileNewPage::class)]
final class ProfileNewPageTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_page_offers_the_drivers_the_user_has_and_starts_on_the_first(): void
    {
        $this->actor();
        $this->codexAccount('Work');

        $codex = new CodexAccountProvider();

        $this->get('/profiles/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('detail.component.path', 'exports/ProfileForm')
            ->where('newProfile.createHref', route('profiles.store'))
            ->has('newProfile.agent.drivers', 1)
            ->where('newProfile.agent.driver', $codex->key())
            ->where('newProfile.agent.model', $codex->models()->all()[0]->key())
            ->where('newProfile.agent.effort', $codex->models()->defaultEffort()->key())
            ->where('newProfile.access.canStartAgents', false)
            ->where(
                'newProfile.placeholders',
                fn (Collection $placeholders): bool => $placeholders->contains('value', 'agent.name'),
            ));
    }

    public function test_the_page_offers_both_drivers_when_the_user_has_both(): void
    {
        $this->actor();
        $this->heldAccount(new ClaudeAccountProvider(), 'Home');
        $this->codexAccount('Work');

        $this->get('/profiles/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('newProfile.agent.drivers', 2));
    }

    public function test_the_page_offers_no_driver_to_a_user_without_one(): void
    {
        $this->actor();

        $first = $this->app->make(AccountProviderRegistry::class)->all()[0];

        $this->get('/profiles/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('newProfile.agent.drivers', 0)
            ->where('newProfile.agent.driver', $first->key()));
    }
}
