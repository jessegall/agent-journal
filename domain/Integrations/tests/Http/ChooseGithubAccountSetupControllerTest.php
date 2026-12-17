<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Http\Controllers\ChooseGithubAccountSetupController;
use Domain\Integrations\Tests\Support\SeedsIntegrations;

#[Tests(ChooseGithubAccountSetupController::class)]
final class ChooseGithubAccountSetupControllerTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_connected_account_is_kept_for_the_next_steps_and_its_repositories_open(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $account = $this->connectedAccount($this->actor());

        $this->get(route('projects.add.github.accounts.choose', ['integration' => $account->id]))
            ->assertRedirect(route('projects.add.github.repositories'))
            ->assertSessionHas('setup.github.accountId', $account->id);
    }

    public function test_an_account_that_is_not_connected_is_refused(): void
    {
        $account = $this->waitingAccount($this->actor());

        $this->expectException(IntegrationAccountRefused::class);

        $this->get(route('projects.add.github.accounts.choose', ['integration' => $account->id]));
    }
}
