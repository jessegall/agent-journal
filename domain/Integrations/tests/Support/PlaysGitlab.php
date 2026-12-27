<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Http\Contracts\DnsHostResolver;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\SignIns\Dto\SignInAnswers;
use Domain\Integrations\Commands\ConnectGitServer\ConnectGitServerCommand;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Services\GitlabVersionControl;
use Domain\Integrations\Support\KeyDetailsFinder;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\NamedHostResolver;

/**
 * Plays gitlab.com with one user, their keys and two projects: one of their own and one in a nested group they only
 * read.
 */
trait PlaysGitlab
{
    private const string GITLAB_USER = 'ada';

    private const string GITLAB_KEY = 'a-fake-gitlab-key';

    /**
     * A key that works and may not read whose it is.
     */
    private const string NARROW_KEY = 'a-fake-narrow-key';

    private const string OWN_PROJECT = 'ada/Garden';

    private const string GROUP_PROJECT = 'acme/web/site';

    private const string TAKEN_PROJECT = 'taken';

    /**
     * What GitLab keeps of the key that works.
     *
     * @var array{scopes: list<string>, expires_at: string|null}
     */
    private array $gitlabKey;

    /**
     * Answers as GitLab for a key with this scope that ends on the day; from then on when it was played before.
     *
     * @param  string  $scope
     * @param  Option<string>  $endsOn
     */
    private function playGitlab(string $scope = 'api', Option $endsOn = new Some('2027-03-12')): void
    {
        $this->gitlabKey = [
            'scopes' => [$scope],
            'expires_at' => $endsOn->getOrElse(null),
        ];

        $this->app->instance(DnsHostResolver::class, new NamedHostResolver([
            GitlabVersionControl::HOST => ['93.184.215.16'],
            'git.example.com' => ['93.184.215.15'],
        ]));

        Http::fake([
            'https://gitlab.com/api/v4/*' => fn (Request $request): PromiseInterface => match (true) {
                $request->hasHeader('Authorization', 'Bearer '.self::NARROW_KEY) => Http::response(
                    ['error' => 'insufficient_scope'],
                    403,
                ),
                $request->hasHeader('Authorization', 'Bearer '.self::GITLAB_KEY) => $this->gitlabReplyTo($request),
                default => Http::response(['message' => '401 Unauthorized'], 401),
            },
            '*' => Http::response('<html></html>', 404),
        ]);
    }

    /**
     * An account of the actor at gitlab.com, connected with the key.
     */
    private function gitlabAccount(Actor $actor): IntegrationAccount
    {
        $signIn = $this->app->make(GitlabVersionControl::class)->signIn(new SignInAnswers(['key' => self::GITLAB_KEY]));

        $details = $this->app->make(KeyDetailsFinder::class)->detailsOf(
            GitlabVersionControl::KEY,
            GitlabVersionControl::HOST,
            self::GITLAB_KEY,
        );

        $command = new ConnectGitServerCommand($signIn, GitlabVersionControl::KEY, $details);
        $account = $this->asActor($actor, fn () => $this->dispatch($command));

        return IntegrationAccount::query()->findOrFail($account->id);
    }

    /**
     * What GitLab answers to a request with the key that works.
     */
    private function gitlabReplyTo(Request $request): PromiseInterface
    {
        $path = (string) parse_url($request->url(), PHP_URL_PATH);

        if ($request->method() === 'POST') {
            return $request['path'] === self::TAKEN_PROJECT
                ? Http::response(['message' => ['path' => ['has already been taken']]], 400)
                : Http::response(['path_with_namespace' => self::GITLAB_USER.'/'.$request['path']], 201);
        }

        return match ($path) {
            '/api/v4/user' => Http::response(['id' => 7, 'username' => self::GITLAB_USER]),
            '/api/v4/personal_access_tokens/self' => Http::response($this->gitlabKey),
            '/api/v4/projects' => Http::response([
                self::projectRecord(self::OWN_PROJECT, 'private', ['project_access' => ['access_level' => 50]]),
                self::projectRecord(self::GROUP_PROJECT, 'public', ['group_access' => ['access_level' => 20]]),
            ]),
            default => Http::response(['message' => '404 Not Found'], 404),
        };
    }

    /**
     * A project as GitLab lists it, with the role of the user in it or in its group.
     *
     * @param  string  $path
     * @param  string  $visibility
     * @param  array<string, array{access_level: int}>  $roles
     * @return array<string, mixed>
     */
    private static function projectRecord(string $path, string $visibility, array $roles): array
    {
        return [
            'path_with_namespace' => $path,
            'visibility' => $visibility,
            'last_activity_at' => '2026-12-01T10:00:00.000Z',
            'permissions' => $roles,
        ];
    }
}
