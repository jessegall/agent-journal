<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Http\Pages\AddProject\AddGithubConnectingPage;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Bus;
use Inertia\Testing\AssertableInertia;

#[PageTest(AddGithubConnectingPage::class)]
final class AddGithubConnectingPageTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_dialog_waits_while_the_repository_is_copied_and_goes_on_to_the_project_added(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->agentsDisk();

        $account = $this->connectedAccount($this->actor());
        $import = $this->dispatch(new CreateRepositoryImportCommand($account->id, $this->importData()));

        $this->withSession(['setup.github' => [
            'accountId' => $account->id,
            'importId' => $import->id,
        ]])
            ->get(route('projects.add.github.connecting'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('dialog/Index')
                ->where('dialog.title', __('projects.add_project_dialog.title'))
                ->where('body.path', 'components/setups/GithubConnectingStep')
                ->where('layout.line', self::READABLE_REPOSITORY)
                ->where('importStatus', 'cloning')
                ->where('nextHref', route('projects.add.connected', $import->projectId->get()))
                ->where('retryHref', route('projects.add.github.repositories')));
    }
}
