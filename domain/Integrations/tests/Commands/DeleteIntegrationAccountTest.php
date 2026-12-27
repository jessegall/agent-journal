<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Http\Actions\ReaderActionAddress;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Commands\DeleteIntegrationAccount\DeleteIntegrationAccountCommand;
use Domain\Integrations\Commands\RenewIntegrationAccount\RenewIntegrationAccountCommand;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Data\RenewIntegrationAccountData;
use Domain\Integrations\Events\IntegrationAccountCreated;
use Domain\Integrations\Events\IntegrationAccountDeleted;
use Domain\Integrations\Events\IntegrationAccountEvent;
use Domain\Integrations\Events\IntegrationAccountRenewed;
use Domain\Integrations\Events\IntegrationAccountUpdated;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\Models\Project;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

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

    public function test_the_events_of_an_account_hold_its_ids_alone(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->recordEvents();

        $account = $this->accountAwaitingApproval($this->actor());
        $service = $this->app->make(IntegrationRegistry::class)->get(IntegrationManifestData::GITHUB);

        $approval = RenewIntegrationAccountData::new(
            self::FAKE_TOKEN,
            $service->readsHash(),
        );

        $this->dispatch(new RenewIntegrationAccountCommand($account->id, $approval));
        $this->dispatch(new DeleteIntegrationAccountCommand($account->id));

        $expected = [
            'accountId' => $account->id,
            'number' => $account->number,
            'actorId' => $account->actorId,
        ];

        foreach ([
            IntegrationAccountCreated::class,
            IntegrationAccountUpdated::class,
            IntegrationAccountRenewed::class,
            IntegrationAccountDeleted::class,
        ] as $event) {
            $this->assertRaised(
                $event,
                static fn (IntegrationAccountEvent $raised): bool => get_object_vars($raised) === $expected,
            );
        }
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

        $project = $this->domain(ProjectsApi::class)->findOrFailById($import->projectId->get());

        $fill = Project::query()
            ->findOrFail($project->id)
            ->allOperations()
            ->firstWhere('type', StorageOperationType::Fill);

        $this->assertSame(StorageOperationStatus::Failed, $fill->status);
        $this->assertSame(__('integrations.clone.disconnected'), $fill->outcome->get());
        $this->assertDatabaseCount('repository_imports', 0);
        $this->assertDatabaseHas('project_github_accounts', [
            'project_id' => $project->id,
            'account_id' => null,
            'repository' => self::READABLE_REPOSITORY,
        ]);
    }

    public function test_the_owner_disconnects_it_from_its_page_and_ends_on_the_list(): void
    {
        $this->fakeSecrets();

        $account = $this->waitingAccount($this->actor());
        $address = ReaderActionAddress::of(DeleteIntegrationAccountCommand::class, $account->id, ['notice' => 'Gone.']);

        $this->from(route('integrations.show', $account->id))
            ->post($address)
            ->assertRedirect(route('integrations.index'))
            ->assertInertiaFlash('notice', 'Gone.');

        $this->assertDatabaseMissing('integration_accounts', ['id' => $account->id]);
    }

    public function test_nobody_else_disconnects_it(): void
    {
        $this->fakeSecrets();

        $account = $this->waitingAccount($this->newActor());

        $this->actor();
        $this->withExceptionHandling();
        $this->post(ReaderActionAddress::of(DeleteIntegrationAccountCommand::class, $account->id))->assertNotFound();

        $this->assertDatabaseHas('integration_accounts', ['id' => $account->id]);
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
