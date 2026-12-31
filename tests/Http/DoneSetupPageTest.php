<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Http\Pages\Setups\FirstAccount\DoneSetupPage;
use Illuminate\Contracts\Routing\UrlGenerator;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(DoneSetupPage::class)]
final class DoneSetupPageTest extends EngineTestCase
{
    use WritesUpdaterReports;

    public function test_the_last_step_greets_the_user_by_first_name(): void
    {
        $user = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));

        $this->actingAs($user)->get('/setup/done')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/Done')
            ->where('layout.title', __('core.pages.setups.first_account.done.title', ['first_name' => 'Ada']))
            ->where('layout.line', __('core.pages.setups.first_account.done.question'))
            ->missing('layout.primary')
            ->where('where.terminalHref', route('setup.connect.local'))
            ->where('where.elsewhereHref', route('setup.connect'))
            ->where('where.lookAround.label', __('core.pages.setups.action.skip.welcome_label'))
            ->has('where.terminals', 2));
    }

    public function test_over_the_home_network_the_step_goes_on_to_the_code(): void
    {
        $user = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));

        $this->openHomeNetworkAt('https://journal.local');
        $this->app->make(UrlGenerator::class)->useOrigin('https://journal.local');

        $this->actingAs($user)->get('/setup/done')->assertRedirect(route('setup.connect'));
    }
}
