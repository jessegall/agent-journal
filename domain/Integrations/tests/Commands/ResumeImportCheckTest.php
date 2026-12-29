<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Commands\ResumeImportCheck\ResumeImportCheckCommand;
use Domain\Integrations\Jobs\CheckRepositoryImport;
use Domain\Integrations\Resources\RepositoryImportResource;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ResumeImportCheckCommand::class)]
final class ResumeImportCheckTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_stopped_check_starts_again_and_is_refused_after_three_tries(): void
    {
        $import = $this->checkingImport();

        foreach (range(1, 3) as $try) {
            $this->dispatch(new ResumeImportCheckCommand($import->id));
        }

        Queue::assertPushed(CheckRepositoryImport::class, 4);
        $this->assertDatabaseHas('repository_imports', [
            'id' => $import->id,
            'check_status' => 'checking',
        ]);

        $this->dispatch(new ResumeImportCheckCommand($import->id));

        $this->assertDatabaseHas('repository_imports', [
            'id' => $import->id,
            'refusal' => 'unreachable',
        ]);
    }

    /**
     * An import that is still being checked.
     */
    private function checkingImport(): RepositoryImportResource
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->agentsDisk();

        $account = $this->connectedAccount($this->actor());

        Queue::fake([CheckRepositoryImport::class]);

        return $this->dispatch(new CreateRepositoryImportCommand($account->id, $this->importData()));
    }
}
