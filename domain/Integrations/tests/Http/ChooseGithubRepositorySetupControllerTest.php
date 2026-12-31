<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Http\Controllers\ChooseGithubRepositorySetupController;
use Domain\Integrations\Http\Dialogs\GithubRepositoriesDialog;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChooseGithubRepositorySetupController::class)]
final class ChooseGithubRepositorySetupControllerTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_chosen_repository_opens_the_picker_on_it_over_the_page_and_clones_nothing_yet(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $account = $this->connectedAccount($this->actor());
        $picker = DialogReferenceData::to(GithubRepositoriesDialog::class);
        $values = ['repository' => self::READABLE_REPOSITORY];

        $this->from(route('integrations.index'))->post(route('setup.connect.github.account.repository.choose', [
            'integration' => $account->id,
            ...$values,
        ]))
            ->assertRedirect(route('integrations.index'))
            ->assertInertiaFlash('dialog.key', $picker->key)
            ->assertInertiaFlash('dialog.values', $values);

        $this->assertDatabaseEmpty('repository_imports');

        $this->assertDialog(route('integrations.index'), $picker, static fn (AssertableInertia $page) => $page
            ->where('dialog.asked', self::READABLE_REPOSITORY), $values);
    }

    public function test_an_account_that_is_not_connected_is_refused(): void
    {
        $account = $this->waitingAccount($this->actor());

        $this->expectException(IntegrationAccountRefused::class);

        $this->post(route('setup.connect.github.account.repository.choose', [
            'integration' => $account->id,
            'repository' => self::READABLE_REPOSITORY,
        ]));
    }
}
