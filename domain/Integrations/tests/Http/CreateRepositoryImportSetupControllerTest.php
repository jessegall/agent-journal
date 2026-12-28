<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use Domain\Integrations\Http\Controllers\CreateRepositoryImportSetupController;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateRepositoryImportSetupController::class)]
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
                ...$this->importData(self::SECOND_BRANCH)->toArray(),
                'next' => '/setup/github/connecting',
            ])
            ->assertRedirect(route('setup.connect.github.connecting'));

        $this->assertDatabaseHas('repository_imports', [
            'repository' => self::READABLE_REPOSITORY,
            'branch' => self::SECOND_BRANCH,
            'commit' => self::SECOND_COMMIT,
        ]);
    }

    public function test_an_empty_repository_is_confirmed_without_a_commit(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeEmptyRepository();
        $this->agentsDisk();

        $account = $this->connectedAccount($this->actor());

        $this->withSession(['setup.github' => [
            'accountId' => $account->id,
            'importId' => null,
        ]])
            ->post(route('setup.connect.github.repositories.store'), [
                'repository' => self::EMPTY_REPOSITORY,
                'branch' => self::READABLE_BRANCH,
                'commit' => null,
                'next' => '/setup/github/connecting',
            ])
            ->assertRedirect(route('setup.connect.github.connecting'));

        $this->assertDatabaseHas('repository_imports', [
            'repository' => self::EMPTY_REPOSITORY,
            'commit' => null,
        ]);
    }

    public function test_a_branch_that_is_gone_goes_back_with_why(): void
    {
        $this->withExceptionHandling();

        $this->fakeSecrets();
        $this->fakeGithub();

        $account = $this->connectedAccount($this->actor());

        $this->withSession(['setup.github' => [
            'accountId' => $account->id,
            'importId' => null,
        ]])
            ->from(route('setup.connect.github.repositories.preview'))
            ->post(route('setup.connect.github.repositories.store'), [
                'repository' => self::READABLE_REPOSITORY,
                'branch' => 'gone',
                'commit' => self::READABLE_COMMIT,
                'next' => '/setup/github/connecting',
            ])
            ->assertRedirect(route('setup.connect.github.repositories.preview'))
            ->assertSessionHasErrors('branch');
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
