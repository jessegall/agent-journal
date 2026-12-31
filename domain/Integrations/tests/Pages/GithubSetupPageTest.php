<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use Domain\Integrations\Http\Pages\Setups\GithubSetupPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GithubSetupPage::class)]
final class GithubSetupPageTest extends EngineTestCase
{
    public function test_the_step_offers_the_command_and_the_token(): void
    {
        $this->actor();

        $this->get(route('setup.connect.github'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/Github')
            ->where('header.stage', 1)
            ->where('layout.options.0.choice', GithubSetupPage::COMMAND)
            ->where('layout.options.1.choice', GithubSetupPage::TOKEN)
            ->where('layout.back.href', route('setup.connect').'?back=1'));
    }
}
