<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Commands\PassImportCheck\PassImportCheckCommand;
use Domain\Integrations\Data\RepositoryPreviewData;
use Domain\Integrations\Jobs\CheckRepositoryImport;
use Domain\Integrations\Resources\RepositoryImportResource;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PassImportCheckCommand::class)]
final class PassImportCheckTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_import_gets_its_project_once(): void
    {
        $import = $this->checkingImport();

        $preview = RepositoryPreviewData::from([
            'repository' => self::READABLE_REPOSITORY,
            'branch' => self::READABLE_BRANCH,
            'commit' => self::READABLE_COMMIT,
        ]);

        Bus::fake();

        $passed = $this->dispatch(new PassImportCheckCommand($import->id, $preview));
        $again = $this->dispatch(new PassImportCheckCommand($import->id, $preview));

        $this->assertTrue($passed->projectId->isDefined());
        $this->assertSame($passed->projectId->get(), $again->projectId->get());
        $this->assertDatabaseHas('project_github_accounts', ['project_id' => $passed->projectId->get()]);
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
