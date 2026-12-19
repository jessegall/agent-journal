<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Commands\StartCloneAttempt\StartCloneAttemptCommand;
use Domain\Integrations\Commands\UpdateRepositoryImport\UpdateRepositoryImportCommand;
use Domain\Integrations\Data\StartCloneAttemptData;
use Domain\Integrations\Data\UpdateRepositoryImportData;
use Domain\Integrations\Enums\RepositoryImportStatus;
use Domain\Integrations\Exceptions\RepositoryImportRefused;
use Domain\Integrations\Resources\RepositoryImportResource;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Bus;

#[CommandTest(StartCloneAttemptCommand::class)]
final class StartCloneAttemptTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_each_attempt_is_counted_with_its_token_digest_before_its_container_starts(): void
    {
        $import = $this->waitingImport();

        $this->dispatch(new StartCloneAttemptCommand($import->id, $this->digestData('first')));

        $second = $this->dispatch(new StartCloneAttemptCommand($import->id, $this->digestData('second')));

        $this->assertSame(2, $second->attempt);

        $this->assertDatabaseHas('repository_imports', [
            'id' => $import->id,
            'token_digest' => hash('sha256', 'second'),
        ]);
    }

    public function test_an_import_that_ended_gets_no_attempt_and_its_token_stops_working(): void
    {
        $import = $this->waitingImport();

        $this->dispatch(new StartCloneAttemptCommand($import->id, $this->digestData('first')));

        $this->dispatch(
            new UpdateRepositoryImportCommand(
                $import->id,
                UpdateRepositoryImportData::fromRepositoryImportStatus(RepositoryImportStatus::Failed),
            ),
        );

        $this->assertDatabaseHas('repository_imports', [
            'id' => $import->id,
            'token_digest' => null,
        ]);

        $this->expectException(RepositoryImportRefused::class);

        $this->dispatch(new StartCloneAttemptCommand($import->id, $this->digestData('second')));
    }

    /**
     * A waiting import of a connected account.
     */
    private function waitingImport(): RepositoryImportResource
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->agentsDisk();

        $account = $this->connectedAccount($this->actor());

        return $this->dispatch(new CreateRepositoryImportCommand($account->id, $this->importData()));
    }

    /**
     * The attempt's values for the token.
     */
    private function digestData(string $token): StartCloneAttemptData
    {
        return StartCloneAttemptData::new(hash('sha256', $token));
    }
}
