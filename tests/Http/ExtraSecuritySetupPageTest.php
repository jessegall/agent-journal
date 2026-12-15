<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Pages\Setups\FirstAccount\ExtraSecuritySetupPage;
use Inertia\Testing\AssertableInertia;

#[PageTest(ExtraSecuritySetupPage::class)]
final class ExtraSecuritySetupPageTest extends EngineTestCase
{
    public function test_the_step_shows_as_designed(): void
    {
        $user = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));

        $this->actingAs($user)->get('/setup/security')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/ExtraSecurity')
            ->where('header.stage', 4)
            ->where('notNowHref', route('setup.done'))
            ->where('turnOnHref', route('setup.security.store')));
    }
}
