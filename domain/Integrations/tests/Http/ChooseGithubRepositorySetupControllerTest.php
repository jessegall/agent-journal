<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Http\Controllers\ChooseGithubRepositorySetupController;
use Domain\Integrations\Http\Dialogs\GithubRepositoryPreviewDialog;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChooseGithubRepositorySetupController::class)]
final class ChooseGithubRepositorySetupControllerTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_chosen_repository_opens_the_choice_of_its_branch_over_the_page_and_clones_nothing(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $account = $this->connectedAccount($this->actor());
        $preview = DialogReferenceData::to(GithubRepositoryPreviewDialog::class);
        $values = ['repository' => self::READABLE_REPOSITORY];

        $this->from(route('integrations.index'))->post(route('setup.connect.github.account.repository.choose', [
            'integration' => $account->id,
            ...$values,
        ]))
            ->assertRedirect(route('integrations.index'))
            ->assertInertiaFlash('dialog.key', $preview->key)
            ->assertInertiaFlash('dialog.values', $values);

        $this->assertDatabaseEmpty('repository_imports');

        $this->assertDialog(route('integrations.index'), $preview, static fn (AssertableInertia $page) => $page
            ->where('dialog.preview.repository', self::READABLE_REPOSITORY)
            ->has('dialog.branchPicker.branches'), $values);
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
