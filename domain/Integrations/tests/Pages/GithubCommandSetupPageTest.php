<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Http\Pages\Setups\GithubCommandSetupPage;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Inertia\Testing\AssertableInertia;

#[PageTest(GithubCommandSetupPage::class)]
final class GithubCommandSetupPageTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_step_shows_the_waiting_accounts_command(): void
    {
        $account = $this->waitingAccount($this->actor());

        $this->withSession(['setup.github' => ['accountId' => $account->id, 'importId' => null]])
            ->get(route('setup.connect.github.command'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('setups/GithubCommand')
                ->where('githubCommand.command', fn (string $command): bool => str_contains($command, '/integrations/github/'))
                ->where('isConnected', false)
                ->where('nextHref', route('setup.connect.github.repositories')));
    }
}
