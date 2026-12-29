<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Commands\RefuseImportCheck\RefuseImportCheckCommand;
use Domain\Integrations\Enums\CheckRefusal;
use Domain\Integrations\Jobs\CheckRepositoryImport;
use Domain\Integrations\Resources\RepositoryImportResource;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RefuseImportCheckCommand::class)]
final class RefuseImportCheckTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_import_keeps_why_it_got_no_project(): void
    {
        $import = $this->checkingImport();

        $this->dispatch(new RefuseImportCheckCommand($import->id, CheckRefusal::Unreachable));

        $this->assertDatabaseHas('repository_imports', [
            'id' => $import->id,
            'check_status' => 'refused',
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
