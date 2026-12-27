<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Engine\Shell\Segments\ShellSegmentCache;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Http\Middleware\ActAsGitCaller;
use Domain\Integrations\Support\FetchKeyKeeper;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ActAsGitCaller::class)]
final class ActAsGitCallerTest extends EngineTestCase
{
    use SeedsAccounts;

    /**
     * The token the process runs with.
     */
    private const string TOKEN = 'a-process-token';

    /**
     * The id of the process.
     */
    private const string PROCESS = '01kprocess0000000000000001';

    private ShellSegmentCache $segments;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Http::fake(['github.com/*' => Http::response('refs')]);

        $this->actor();

        $this->segments = $this->app->make(ShellSegmentCache::class);

        $this->segments->registerProcess($this->agentActor()->actorId(), self::PROCESS, 'git clone', self::TOKEN);
    }

    public function test_git_in_a_running_process_reaches_github(): void
    {
        $this->listBranches(self::PROCESS, self::TOKEN)->assertOk();
    }

    public function test_the_token_of_another_process_and_no_token_are_refused(): void
    {
        $this->listBranches('01kprocess0000000000000002', self::TOKEN)
            ->assertUnauthorized()
            ->assertHeader('WWW-Authenticate');

        $this->listBranches(self::PROCESS, 'another-token')->assertUnauthorized();

        $this->get('/git/github/octo-test/hello.git/info/refs?service=git-upload-pack')->assertUnauthorized();

        Http::assertNothingSent();
    }

    public function test_the_token_stops_working_once_the_process_ended(): void
    {
        $this->segments->stop(self::PROCESS, microtime(true), 0);

        $this->listBranches(self::PROCESS, self::TOKEN)->assertUnauthorized();
    }

    public function test_a_fetch_key_reads_and_never_pushes(): void
    {
        $key = $this->app->make(FetchKeyKeeper::class)->issueFor(
            $this->agentActor()->actorId(),
            RepositoryAddress::on('github.com', 'octo-test/hello')->get(),
        );
        $repository = '/git/github/octo-test/hello.git';

        $this->listBranches('journal', $key)->assertOk();

        $this->withBasicAuth('journal', $key)
            ->get("{$repository}/info/refs?service=git-receive-pack")
            ->assertUnauthorized();
        $this->withBasicAuth('journal', $key)
            ->post("{$repository}/git-receive-pack?service=git-upload-pack")
            ->assertUnauthorized();
    }

    public function test_a_fetch_key_works_for_a_few_minutes(): void
    {
        $key = $this->app->make(FetchKeyKeeper::class)->issueFor(
            $this->agentActor()->actorId(),
            RepositoryAddress::on('github.com', 'octo-test/hello')->get(),
        );

        $this->travel(5)->minutes();

        $this->listBranches('journal', $key)->assertUnauthorized();
    }

    /**
     * What Git gets when it asks for the branches with the login.
     */
    private function listBranches(string $username, string $password): TestResponse
    {
        return $this->withBasicAuth($username, $password)
            ->get('/git/github/octo-test/hello.git/info/refs?service=git-upload-pack');
    }
}
