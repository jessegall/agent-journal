<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Pages\Setups\FirstAccount\BackupCodesSetupPage;
use Inertia\Testing\AssertableInertia;

#[PageTest(BackupCodesSetupPage::class)]
final class BackupCodesSetupPageTest extends EngineTestCase
{
    public function test_the_step_shows_as_designed(): void
    {
        $user = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));

        $this->actingAs($user)->post('/setup/security');

        $this->actingAs($user)->get('/setup/codes')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/BackupCodes')
            ->where('header.stage', 6)
            ->has('codes', 8)
            ->where('nextHref', route('setup.done')));
    }
}
