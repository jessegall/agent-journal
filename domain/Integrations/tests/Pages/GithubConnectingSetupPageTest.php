<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Data\CreateRepositoryImportData;
use Domain\Integrations\Http\Pages\Setups\GithubConnectingSetupPage;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Bus;
use Inertia\Testing\AssertableInertia;

#[Tests(GithubConnectingSetupPage::class)]
final class GithubConnectingSetupPageTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_step_waits_while_the_repository_is_copied(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();
        $actor = $this->actor();
        $account = $this->connectedAccount($actor);
        $data = CreateRepositoryImportData::from(['repository' => self::READABLE_REPOSITORY]);
        $import = $this->dispatch(new CreateRepositoryImportCommand($actor->getKey(), $account->id, $data));

        $this->withSession(['setup.github' => ['accountId' => $account->id, 'importId' => $import->id]])
            ->get(route('setup.github.connecting'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('setups/GithubConnecting')
                ->where('layout.line', self::READABLE_REPOSITORY)
                ->where('importStatus', 'cloning'));
    }
}
