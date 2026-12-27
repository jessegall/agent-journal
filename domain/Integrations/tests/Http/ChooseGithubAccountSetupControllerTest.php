<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Http\Controllers\ChooseGithubAccountSetupController;
use Domain\Integrations\Http\Dialogs\GithubRepositoriesDialog;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChooseGithubAccountSetupController::class)]
final class ChooseGithubAccountSetupControllerTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_connected_account_is_kept_for_the_next_steps_and_its_repositories_open(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $account = $this->connectedAccount($this->actor());

        $this->from(route('projects.index'))->post(
            route('setup.connect.github.account.choose', ['integration' => $account->id]),
        )
            ->assertRedirect(route('projects.index'))
            ->assertInertiaFlash('dialog.key', DialogReferenceData::to(GithubRepositoriesDialog::class)->key)
            ->assertSessionHas('setup.github.accountId', $account->id);
    }

    public function test_an_account_that_is_not_connected_is_refused(): void
    {
        $account = $this->waitingAccount($this->actor());

        $this->expectException(IntegrationAccountRefused::class);

        $this->post(route('setup.connect.github.account.choose', ['integration' => $account->id]));
    }
}
