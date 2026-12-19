<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Commands\DeleteIntegrationAccount\DeleteIntegrationAccountCommand;
use Domain\Integrations\Events\IntegrationAccountDeleted;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\Models\Project;
use Illuminate\Support\Facades\Bus;

#[CommandTest(DeleteIntegrationAccountCommand::class)]
final class DeleteIntegrationAccountTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_account_goes_and_its_secret_is_erased(): void
    {
        $secrets = $this->fakeSecrets();

        $this->fakeGithub();

        $actor = $this->actor();
        $account = $this->connectedAccount($actor);

        $this->assertSame(1, $secrets->count());

        $this->dispatch(new DeleteIntegrationAccountCommand($account->id));

        $this->assertDatabaseCount('integration_accounts', 0);
        $this->assertSame(0, $secrets->count());
    }

    public function test_disconnecting_fails_the_folder_an_unfinished_clone_was_filling(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->agentsDisk();

        $account = $this->connectedAccount($this->actor());
        $import = $this->dispatch(new CreateRepositoryImportCommand($account->id, $this->importData()));

        $this->dispatch(new DeleteIntegrationAccountCommand($account->id));

        $project = $this->domain(ProjectsApi::class)->findOrFail($import->projectId->get());

        $fill = Project::query()
            ->findOrFail($project->id)
            ->allOperations()
            ->firstWhere('type', StorageOperationType::Fill);

        $this->assertSame(StorageOperationStatus::Failed, $fill->status);
        $this->assertSame(__('integrations.clone.disconnected'), $fill->outcome->get());
        $this->assertDatabaseCount('repository_imports', 0);
    }

    public function test_a_waiting_account_goes_with_no_secret_to_erase(): void
    {
        $secrets = $this->fakeSecrets();
        $actor = $this->actor();
        $account = $this->waitingAccount($actor);

        $this->recordEvents();

        $this->dispatch(new DeleteIntegrationAccountCommand($account->id));

        $this->assertDatabaseCount('integration_accounts', 0);
        $this->assertRaised(IntegrationAccountDeleted::class);
        $this->assertSame(0, $secrets->count());
    }
}
