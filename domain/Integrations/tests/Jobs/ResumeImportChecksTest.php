<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Jobs;

use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Jobs\CheckRepositoryImport;
use Domain\Integrations\Jobs\ResumeImportChecks;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ResumeImportChecks::class)]
final class ResumeImportChecksTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_check_whose_job_died_is_picked_up_again(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $account = $this->connectedAccount($this->actor());

        Queue::fake([CheckRepositoryImport::class]);

        $this->dispatch(new CreateRepositoryImportCommand($account->id, $this->importData()));

        $this->app->call([new ResumeImportChecks(), 'handle']);

        Queue::assertPushed(CheckRepositoryImport::class, 1);

        $this->travel(6)->minutes();

        $this->app->call([new ResumeImportChecks(), 'handle']);

        Queue::assertPushed(CheckRepositoryImport::class, 2);
    }
}
