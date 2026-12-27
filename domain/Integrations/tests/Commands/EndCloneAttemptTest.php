<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Commands\EndCloneAttempt\EndCloneAttemptCommand;
use Domain\Integrations\Commands\StartCloneAttempt\StartCloneAttemptCommand;
use Domain\Integrations\Data\StartCloneAttemptData;
use Domain\Integrations\Resources\RepositoryImportResource;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(EndCloneAttemptCommand::class)]
final class EndCloneAttemptTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_token_of_an_attempt_stops_working_once_its_container_ended(): void
    {
        $import = $this->waitingImport();

        $this->dispatch(new StartCloneAttemptCommand($import->id, $this->digestData('first')));
        $this->dispatch(new EndCloneAttemptCommand($import->id));

        $this->assertDatabaseHas('repository_imports', [
            'id' => $import->id,
            'token_digest' => null,
            'attempt' => 1,
        ]);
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
