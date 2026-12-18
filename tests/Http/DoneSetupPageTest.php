<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Pages\Setups\FirstAccount\DoneSetupPage;
use Inertia\Testing\AssertableInertia;

#[PageTest(DoneSetupPage::class)]
final class DoneSetupPageTest extends EngineTestCase
{
    public function test_the_last_step_greets_the_user_by_first_name(): void
    {
        $user = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));

        $this->actingAs($user)->get('/setup/done')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/Done')
            ->where('layout.title', __('core.pages.setups.first_account.done.title', ['first_name' => 'Ada']))
            ->where('nextHref', route('setup.connect')));
    }
}
