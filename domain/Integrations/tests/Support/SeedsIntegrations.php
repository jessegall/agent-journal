<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Http\Contracts\DnsHostResolver;
use App\Engine\Testing\EngineTestCase;
use App\Engine\Testing\NamedHostResolver;
use Domain\Integrations\Commands\CreateIntegrationAccount\CreateIntegrationAccountCommand;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Commands\RenewIntegrationAccount\RenewIntegrationAccountCommand;
use Domain\Integrations\Commands\UpdateIntegrationAccount\UpdateIntegrationAccountCommand;
use Domain\Integrations\Commands\UpdateRepositoryImport\UpdateRepositoryImportCommand;
use Domain\Integrations\Data\CreateIntegrationAccountData;
use Domain\Integrations\Data\CreateRepositoryImportData;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Data\RenewIntegrationAccountData;
use Domain\Integrations\Data\UpdateIntegrationAccountData;
use Domain\Integrations\Data\UpdateRepositoryImportData;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resources\IntegrationAccountResource;
use Domain\Integrations\Resources\RepositoryImportResource;
use Domain\Integrations\Support\IntegrationManifestReader;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Resources\ProjectResource;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Tests\Drivers\SeenDocker;

/**
 * What a test of the Integrations domain seeds with: GitHub's answers played with fake values, a secret store held in
 * memory, and accounts that wait or are connected.
 *
 * @phpstan-require-extends EngineTestCase
 */
trait SeedsIntegrations
{
    /**
     * The fake token.
     */
    private const string FAKE_TOKEN = 'fake-token-for-tests';

    /**
     * The fake login.
     */
    protected const string FAKE_LOGIN = 'octo-test';

    /**
     * The readable repository.
     */
    protected const string READABLE_REPOSITORY = 'octo-test/hello';

    /**
     * The readable branch.
     */
    protected const string READABLE_BRANCH = 'main';

    /**
     * A public address of GitHub's API.
     */
    protected const string GITHUB_ADDRESS = '140.82.121.6';

    /**
     * A public address of Linear's API.
     */
    protected const string LINEAR_ADDRESS = '35.231.147.226';

    /**
     * The fake Linear user's name.
     */
    protected const string LINEAR_LOGIN = 'Ada Test';

    /**
     * The fake Linear issue's identifier.
     */
    protected const string LINEAR_ISSUE = 'APP-42';

    /**
     * The repository name the fake login has already.
     */
    protected const string TAKEN_NAME = 'taken';

    /**
     * The readable commit.
     */
    protected const string READABLE_COMMIT = '7fd1a60b01f91b314f59955a4e4d4e80d8edf11d';

    /**
     * Answers GitHub's API host with a public address, as the DNS would.
     */
    protected function setUpSeedsIntegrations(): void
    {
        $hosts = new NamedHostResolver([
            'api.github.com' => [self::GITHUB_ADDRESS],
            'api.linear.app' => [self::LINEAR_ADDRESS],
        ]);

        $this->app->instance(DnsHostResolver::class, $hosts);
    }

    /**
     * Plays GitHub's API: the token belongs to the fake login and reads one repository, and nothing else.
     */
    protected function fakeGithub(): void
    {
        Http::fake([
            'api.github.com/user' => Http::response([
                'id' => 4242,
                'login' => self::FAKE_LOGIN,
            ]),
            'api.github.com/user/repos*' => Http::response([
                [
                    'full_name' => self::READABLE_REPOSITORY,
                    'updated_at' => '2026-12-01T10:00:00Z',
                ],
                [
                    'full_name' => 'octo-test/notes',
                    'updated_at' => '2026-11-20T08:30:00Z',
                ],
            ]),
            'api.github.com/repos/'.self::READABLE_REPOSITORY.'/commits/'.self::READABLE_BRANCH => Http::response(
                ['sha' => self::READABLE_COMMIT],
            ),
            'api.github.com/repos/'.self::READABLE_REPOSITORY => Http::response([
                'full_name' => self::READABLE_REPOSITORY,
                'default_branch' => self::READABLE_BRANCH,
            ]),
            'api.github.com/*' => Http::response(['message' => 'Not Found'], 404),
        ]);
    }

    /**
     * Plays GitHub's API for a publication: the token belongs to the fake login, and a new repository of any name is
     * made for it, except one of the taken name.
     */
    protected function fakeGithubRepositories(): void
    {
        Http::fake([
            'api.github.com/user' => Http::response([
                'id' => 4242,
                'login' => self::FAKE_LOGIN,
            ]),
            'api.github.com/user/repos' => static fn (Request $request) => $request['name'] === self::TAKEN_NAME
                ? Http::response(['message' => 'Repository creation failed.'], 422)
                : Http::response([
                    'full_name' => self::FAKE_LOGIN.'/'.$request['name'],
                    'private' => $request['private'],
                ], 201),
            'api.github.com/*' => Http::response(['message' => 'Not Found'], 404),
        ]);
    }

    /**
     * A project whose files the journal keeps in a new Git repository, ready to be published.
     */
    protected function publishableProject(): ProjectResource
    {
        $this->agentsDisk();

        $created = $this->dispatch(
            new CreateProjectCommand(CreateProjectData::new(name: 'Garden planner', startsRepository: true)),
        );

        return $this->domain(ProjectsApi::class)->findOrFail($created->id);
    }

    /**
     * Plays Linear's GraphQL API: the key belongs to the fake user, who sees one issue.
     */
    protected function fakeLinear(): void
    {
        Http::fake([
            'api.linear.app/graphql' => static fn (Request $request) => str_contains(
                (string) $request['query'],
                'viewer',
            )
                ? Http::response(['data' => ['viewer' => [
                    'id' => 'lin-7',
                    'name' => self::LINEAR_LOGIN,
                ]]])
                : Http::response(['data' => ['issues' => ['nodes' => [[
                    'title' => 'Sign in',
                    'identifier' => self::LINEAR_ISSUE,
                ]]]]]),
        ]);
    }

    /**
     * The agents' Docker, whose disk has room for a project's volume.
     */
    protected function agentsDisk(): SeenDocker
    {
        $docker = new SeenDocker();

        $docker->output = "Filesystem 1024-blocks Used Available Capacity Mounted on\n/dev/vda1 209715200 165675008 44040192 79% /files\n";

        $this->app->instance(DockerService::class, $docker);

        return $docker;
    }

    /**
     * What an import of the readable repository's previewed commit is made with.
     */
    protected function importData(): CreateRepositoryImportData
    {
        return CreateRepositoryImportData::new(self::READABLE_REPOSITORY, self::READABLE_BRANCH, self::READABLE_COMMIT);
    }

    /**
     * A new account of the actor that waits for its token.
     */
    protected function waitingAccount(Actor $actor): IntegrationAccountResource
    {
        return $this->asActor(
            $actor,
            fn () => $this->dispatch(
                new CreateIntegrationAccountCommand(
                    CreateIntegrationAccountData::new(provider: IntegrationManifestData::GITHUB),
                ),
            ),
        );
    }

    /**
     * A new account of the actor, connected with the fake token.
     */
    protected function connectedAccount(Actor $actor): IntegrationAccountResource
    {
        $waiting = $this->waitingAccount($actor);
        $code = $this->codeOf($waiting->id);

        return $this->dispatch(
            new UpdateIntegrationAccountCommand(
                $waiting->id,
                UpdateIntegrationAccountData::new(code: $code, token: self::FAKE_TOKEN),
            ),
        );
    }

    /**
     * A new account of the actor, connected with the fake token and with its reads approved.
     */
    protected function readyAccount(Actor $actor): IntegrationAccountResource
    {
        $connected = $this->connectedAccount($actor);
        $service = $this->app->make(IntegrationRegistry::class)->get(IntegrationManifestData::GITHUB);

        $data = RenewIntegrationAccountData::new(self::FAKE_TOKEN, $service->readsHash(), IntegrationAccount::NO_READS);

        $this->dispatch(new RenewIntegrationAccountCommand($connected->id, $data));

        return $connected;
    }

    /**
     * An import of the readable repository whose clone failed, made with GitHub and the jobs faked.
     */
    protected function failedImport(): RepositoryImportResource
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->agentsDisk();

        $account = $this->connectedAccount($this->actor());
        $import = $this->dispatch(new CreateRepositoryImportCommand($account->id, $this->importData()));
        $data = UpdateRepositoryImportData::failed(__('integrations.clone.commit_gone'));

        return $this->dispatch(new UpdateRepositoryImportCommand($import->id, $data));
    }

    /**
     * Withdraws every service file, as an operator who removed them.
     */
    protected function removeServices(): void
    {
        $folder = storage_path('framework/testing/no-services-'.uniqid());
        $files = new Filesystem();

        $files->ensureDirectoryExists($folder);

        $this->app->instance(
            IntegrationRegistry::class,
            new IntegrationRegistry($this->app->make(IntegrationManifestReader::class), $folder),
        );

        $this->beforeApplicationDestroyed(static fn (): bool => $files->deleteDirectory($folder));
    }

    /**
     * The one-time code the waiting account holds.
     */
    protected function codeOf(string $accountId): string
    {
        $integrationAccount = IntegrationAccount::query()->findOrFail($accountId);

        return $integrationAccount->oneTimeCode()->get();
    }
}
