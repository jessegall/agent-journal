<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use Domain\Integrations\Enums\CheckRefusal;
use Domain\Integrations\Http\Controllers\CreateRepositoryImportSetupController;
use Domain\Integrations\Jobs\CheckRepositoryImport;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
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

    public function test_the_request_asks_github_nothing_and_the_connecting_step_shows_the_refusal(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $account = $this->connectedAccount($this->actor());
        $asked = Http::recorded()->count();

        Queue::fake([CheckRepositoryImport::class]);

        $this->withSession(['setup.github' => [
            'accountId' => $account->id,
            'importId' => null,
        ]])
            ->post(route('setup.connect.github.repositories.store'), [
                'repository' => self::UNREADABLE_REPOSITORY,
                'branch' => self::READABLE_BRANCH,
                'commit' => self::READABLE_COMMIT,
                'next' => '/setup/github/connecting',
            ])
            ->assertRedirect(route('setup.connect.github.connecting'));

        Http::assertSentCount($asked);

        $this->get(route('setup.connect.github.connecting'))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('importStatus', 'checking'));

        $import = RepositoryImport::query()->firstOrFail();

        $this->app->call([new CheckRepositoryImport($import->id), 'handle']);

        $reason = CheckRefusal::Unreadable->words(self::UNREADABLE_REPOSITORY);

        $this->get(route('setup.connect.github.connecting'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('importStatus', 'failed')
                ->where('importFailure', $reason));
    }
}
