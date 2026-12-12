<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Http\Pages\Setups\GithubTokenSetupPage;
use Inertia\Testing\AssertableInertia;

#[Tests(GithubTokenSetupPage::class)]
final class GithubTokenSetupPageTest extends EngineTestCase
{
    public function test_the_step_takes_a_token(): void
    {
        $this->actor();

        $this->get(route('setup.github.token'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/GithubToken')
            ->where('connectHref', route('setup.github.account.store'))
            ->has('layout.primary'));
    }
}
