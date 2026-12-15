<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Pages\Setups\FirstAccount\ScanSetupPage;
use Inertia\Testing\AssertableInertia;

#[PageTest(ScanSetupPage::class)]
final class ScanSetupPageTest extends EngineTestCase
{
    public function test_the_step_shows_as_designed(): void
    {
        $user = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));

        $this->actingAs($user)->post('/setup/security');

        $this->actingAs($user)->get('/setup/scan')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/Scan')
            ->where('header.stage', 5)
            ->where('qrCodeSvg', fn (string $svg): bool => str_contains($svg, '<svg'))
            ->has('keyGroups'));
    }
}
