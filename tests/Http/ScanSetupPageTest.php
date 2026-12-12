<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Pages\Setups\FirstAccount\ScanSetupPage;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

#[Tests(ScanSetupPage::class)]
final class ScanSetupPageTest extends EngineTestCase
{
    public function test_the_step_shows_as_designed(): void
    {
        $user = User::createFirst('Ada', 'Lovelace', 'ada@example.com', 'secret-words');
        $this->actingAs($user)->post('/setup/security');

        $this->actingAs($user)->get('/setup/scan')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/Scan')
            ->where('header.stage', 5)
            ->where('qrCodeSvg', fn (string $svg): bool => str_contains($svg, '<svg'))
            ->has('keyGroups'));
    }
}
