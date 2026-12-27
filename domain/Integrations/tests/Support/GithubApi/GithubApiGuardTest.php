<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support\GithubApi;

use Domain\Integrations\Http\Requests\RelayGithubApiRequest;
use Domain\Integrations\Support\GithubApi\GithubApiGuard;
use Illuminate\Routing\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GithubApiGuard::class)]
final class GithubApiGuardTest extends EngineTestCase
{
    /**
     * @return list<array{string, string}>
     */
    public static function allowedRequests(): array
    {
        return [
            ['GET', 'api.github.com/user'],
            ['GET', 'api.github.com/repos/a/b/contents/src/keys/hooks'],
            ['HEAD', 'api.github.com/repos/a/b'],
            ['POST', 'api.github.com/repos/a/b/issues'],
            ['PATCH', 'api.github.com/repos/a/b/issues/7'],
            ['POST', 'api.github.com/repos/a/b/issues/7/comments'],
            ['DELETE', 'api.github.com/repos/a/b/issues/7/labels/wrong%2Fsize'],
            ['PUT', 'api.github.com/repos/a/b/pulls/8/merge'],
            ['POST', 'api.github.com/repos/a/b/pulls/8/comments/5/replies'],
            ['PATCH', 'api.github.com/repos/a/b/labels/kind%2Fbug'],
            ['GET', 'api.github.com/repositories/12/issues'],
            ['POST', 'api.github.com/repos/a/b/releases'],
            ['DELETE', 'api.github.com/repos/a/b/releases/assets/3'],
            ['POST', 'uploads.github.com/repos/a/b/releases/3/assets'],
            ['DELETE', 'api.github.com/repos/a/b/git/refs/heads/done'],
            ['POST', 'api.github.com/repos/a/b/actions/workflows/release.yml/dispatches'],
        ];
    }

    #[DataProvider('allowedRequests')]
    public function test_an_agent_reads_and_works_on_issues_pull_requests_releases_and_workflows(
        string $method,
        string $address,
    ): void {
        $this->assertTrue($this->app->make(GithubApiGuard::class)->refusalOf(self::requestOf($method, $address))->isEmpty());
    }

    /**
     * @return list<array{string, string}>
     */
    public static function refusedRequests(): array
    {
        return [
            ['DELETE', 'api.github.com/repos/a/b'],
            ['PATCH', 'api.github.com/repos/a/b'],
            ['POST', 'api.github.com/repos/a/b/transfer'],
            ['POST', 'api.github.com/repos/a/b/keys'],
            ['GET', 'api.github.com/repos/a/b/hooks'],
            ['GET', 'api.github.com/repositories/12/hooks'],
            ['GET', 'api.github.com/organizations/9/actions/secrets'],
            ['POST', 'api.github.com/repos/a/b/pulls/8/codespaces'],
            ['GET', 'api.github.com/repos/a/b/actions/secrets'],
            ['GET', 'api.github.com/repos/a/b/environments/c%2Fd/secrets'],
            ['GET', 'api.github.com/user/emails'],
            ['PUT', 'api.github.com/repos/a/b/collaborators/c'],
            ['PUT', 'api.github.com/repos/a/b/branches/main/protection'],
            ['POST', 'api.github.com/user/repos'],
            ['DELETE', 'api.github.com/repos/a/b/issues/comments/7'],
            ['DELETE', 'api.github.com/repos/a/b/releases/3'],
            ['DELETE', 'api.github.com/repos/a/b/git/refs/tags/v1'],
            ['POST', 'api.github.com/repos/a/b/issues/%2e%2e/keys'],
            ['DELETE', 'uploads.github.com/repos/a/b/releases/3/assets'],
            ['POST', 'uploads.github.com/repos/a/b/issues'],
        ];
    }

    #[DataProvider('refusedRequests')]
    public function test_anything_else_is_refused(string $method, string $address): void
    {
        $refusal = $this->app->make(GithubApiGuard::class)->refusalOf(self::requestOf($method, $address));

        $this->assertStringContainsString($method, $refusal->getOrElse(''));
    }

    /**
     * The request as the journal gets it from the front door.
     */
    private static function requestOf(string $method, string $address): RelayGithubApiRequest
    {
        $request = RelayGithubApiRequest::create("/git/github/{$address}", $method);

        $route = new Route([$method], '/git/github/{host}/{path}', [])->where('path', '.+');

        $route->bind($request);
        $request->setRouteResolver(static fn (): Route => $route);

        return $request;
    }
}
