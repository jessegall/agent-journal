<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Http\Controllers\CreateRepositoryImportSetupController;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Bus;

#[Tests(CreateRepositoryImportSetupController::class)]
final class CreateRepositoryImportSetupControllerTest extends EngineTestCase
{
    use SeedsIntegrations;

    private const string UNREADABLE_REPOSITORY = 'someone-else/secret';

    public function test_a_confirmed_preview_starts_its_import_and_shows_it_connecting(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->agentsDisk();

        $account = $this->connectedAccount($this->actor());

        $this->withSession(['setup.github' => [
            'accountId' => $account->id,
            'importId' => null,
        ]])
            ->post(route('setup.connect.github.repositories.store'), [
                ...$this->importData()->toArray(),
                'next' => '/setup/github/connecting',
            ])
            ->assertRedirect(route('setup.connect.github.connecting'));

        $this->assertDatabaseHas('repository_imports', ['repository' => self::READABLE_REPOSITORY]);
    }

    public function test_a_repository_the_account_cannot_read_goes_back_with_why(): void
    {
        $this->withExceptionHandling();

        $this->fakeSecrets();
        $this->fakeGithub();

        $account = $this->connectedAccount($this->actor());

        $this->withSession(['setup.github' => [
            'accountId' => $account->id,
            'importId' => null,
        ]])
            ->from(route('setup.connect.github.repositories'))
            ->post(route('setup.connect.github.repositories.store'), [
                'repository' => self::UNREADABLE_REPOSITORY,
                'branch' => self::READABLE_BRANCH,
                'commit' => self::READABLE_COMMIT,
                'next' => '/setup/github/connecting',
            ])
            ->assertRedirect(route('setup.connect.github.repositories'))
            ->assertSessionHasErrors('repository');
    }
}
