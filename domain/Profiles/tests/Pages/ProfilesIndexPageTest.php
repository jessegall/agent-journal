<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Pages;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Drivers\Accounts\Commands\RecordUsageLimits\RecordUsageLimitsCommand;
use App\Engine\Drivers\Accounts\Data\RecordUsageLimitsData;
use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Profiles\Http\Pages\ProfilesIndexPage;
use Domain\Profiles\Tests\Support\SeedsOwnProfiles;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProfilesIndexPage::class)]
final class ProfilesIndexPageTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsOwnProfiles;

    public function test_a_row_shows_the_mark_model_and_effort_of_the_driver_the_user_has(): void
    {
        $profile = $this->profile();

        $this->heldAccount(new CodexAccountProvider(), 'Work');

        $choice = $profile->choices[1];
        $models = new CodexAccountProvider()->models();
        $words = "{$models->labelOf($choice->model)} · {$models->effortLabelOf($choice->effort)}";

        $this->get('/profiles')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.driverMark.label', 'Codex')
            ->where('results.items.0.detail', $words));
    }

    public function test_a_row_without_a_driver_has_no_mark_and_no_model(): void
    {
        $this->profile();

        $this->get('/profiles')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.driverMark', null)
            ->where('results.items.0.detail', null));
    }

    public function test_a_row_shows_the_preferred_driver_until_it_has_no_usage_left(): void
    {
        $this->profile();

        $accountId = $this->heldAccount(new ClaudeAccountProvider(), 'Home');

        $this->heldAccount(new CodexAccountProvider(), 'Work');

        $this->get('/profiles')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.driverMark.label', 'Claude'));

        $resetsAt = CarbonImmutable::now()->addDay()->getTimestamp();
        $data = RecordUsageLimitsData::new([UsageLimitData::ofReport(300, 100, $resetsAt)]);

        $this->dispatch(new RecordUsageLimitsCommand($accountId, $data));

        // The next request reads the accounts anew.
        $this->app->forgetScopedInstances();

        $this->get('/profiles')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.driverMark.label', 'Codex'));
    }

    public function test_the_profiles_show_newest_number_first(): void
    {
        $this->profile();

        $newest = $this->profile();

        $this->get('/profiles')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('frame.title', 'Profiles')
            ->has('results.items', 2)
            ->where('results.items.0.key', $newest->id));
    }

    public function test_the_page_and_its_empty_state_offer_its_new_action(): void
    {
        $this->actor();

        $this->get(route('profiles.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('landingCards.0.line', __('profiles.landing.way_line'))
            ->where('frame.actions.primary.href', route('profiles.new'))
            ->where('frame.actions.primary.dialog', null)
            ->where('frame.forms', []));
    }
}
