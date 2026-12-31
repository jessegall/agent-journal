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

    public function test_a_chosen_repository_starts_its_import_and_comes_back_to_the_picker(): void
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
                'repository' => self::READABLE_REPOSITORY,
                'next' => '/setup/github/repositories',
            ])
            ->assertRedirect(route('setup.connect.github.repositories'));

        $this->assertDatabaseHas('repository_imports', [
            'repository' => self::READABLE_REPOSITORY,
        ]);
    }

    public function test_an_empty_repository_is_taken_without_a_commit(): void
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
                'next' => '/setup/github/repositories',
            ])
            ->assertRedirect(route('setup.connect.github.repositories'));

        $this->assertDatabaseHas('repository_imports', [
            'repository' => self::EMPTY_REPOSITORY,
            'commit' => null,
        ]);
    }

    public function test_the_request_asks_github_nothing_and_the_picker_shows_the_refusal(): void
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
                'next' => '/setup/github/repositories',
            ])
            ->assertRedirect(route('setup.connect.github.repositories'));

        Http::assertSentCount($asked);

        $this->get(route('setup.connect.github.repositories'))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('check.status', 'checking'));

        $import = RepositoryImport::query()->firstOrFail();

        $this->app->call([new CheckRepositoryImport($import->id), 'handle']);

        $reason = CheckRefusal::Unreadable->words(self::UNREADABLE_REPOSITORY);

        $this->get(route('setup.connect.github.repositories'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('check.status', 'refused')
                ->where('check.failure', $reason));
    }
}
