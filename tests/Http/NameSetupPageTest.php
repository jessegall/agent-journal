<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Pages\Setups\FirstAccount\NameSetupPage;
use Inertia\Testing\AssertableInertia;

#[PageTest(NameSetupPage::class)]
final class NameSetupPageTest extends EngineTestCase
{
    public function test_the_step_shows_as_designed(): void
    {
        $this->get('/setup/name')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/Name')
            ->where('header.stage', 1)
            ->where('header.stageCount', 6)
            ->has('layout.back')
            ->where('saveHref', route('setup.name.store')));
    }
}
