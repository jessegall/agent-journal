<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use Domain\Projects\Http\Pages\Setups\ReadySetupPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadySetupPage::class)]
final class ReadySetupPageTest extends EngineTestCase
{
    public function test_the_step_shows_as_designed(): void
    {
        $this->actor();

        $this->get('/setup/ready')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/Ready')
            ->where('layout.isCentred', true)
            ->where('nextHref', route('setups.update', 'welcome')));
    }

    public function test_the_step_of_the_accounts_stands_between_the_project_and_this_step_and_may_be_skipped(): void
    {
        $this->actor();

        $this->get('/setup/accounts')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('header.stage')
            ->has('header.skip')
            ->where('layout.back.href', route('setup.connected').'?back=1')
            ->where('nextHref', route('setup.ready')));
    }
}
