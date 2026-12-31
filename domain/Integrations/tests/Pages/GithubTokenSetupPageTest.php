<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use Domain\Integrations\Http\Pages\Setups\GithubTokenSetupPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GithubTokenSetupPage::class)]
final class GithubTokenSetupPageTest extends EngineTestCase
{
    public function test_the_step_takes_a_token(): void
    {
        $this->actor();

        $this->get(route('setup.connect.github.token'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/GithubToken')
            ->where('header.stage', 1)
            ->where('layout.back.href', route('setup.connect.github').'?back=1')
            ->where('connectHref', route('setup.connect.github.account.store'))
            ->has('layout.primary'));
    }
}
