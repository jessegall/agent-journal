<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support\GithubApi;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Integrations\Support\GithubApi\GraphqlTypeRegistry;
use Domain\Integrations\Tests\Support\CallsGithubApi;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use stdClass;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Sends again the requests each command of the built-in GitHub command line made when it was recorded for acme/site.
 */
#[TestSubject(GraphqlTypeRegistry::class)]
final class GraphqlTypeRegistryTest extends EngineTestCase
{
    use CallsGithubApi;

    private const string COMMANDS = __DIR__.'/../../Fixtures/github-commands.json';

    /**
     * The repository GitHub finds each id in.
     */
    private string $repository = 'acme/site';

    protected function setUp(): void
    {
        parent::setUp();

        $this->startListedTurn([
            'api.github.com/graphql' => fn (Request $sent) => Http::response($this->responseTo($sent)),
            'api.github.com/search/issues*' => Http::response(['items' => []]),
            '*' => Http::response('[]', 200, ['Content-Type' => 'application/json']),
        ]);
    }

    public function test_the_commands_are_those_of_the_version_in_the_images(): void
    {
        $lock = File::get(app_path('Drivers/resources/locks/linux-arm64/gh.lock'));

        $this->assertStringContainsString('gh_'.self::recorded()->version.'_', $lock);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function commandGroups(): array
    {
        $groups = array_map(
            static fn (stdClass $command): string => implode(' ', array_slice(explode(' ', $command->command), 0, 2)),
            self::recorded()->commands,
        );

        return array_combine($groups, array_map(static fn (string $group): array => [$group], $groups));
    }

    #[DataProvider('commandGroups')]
    public function test_every_command_works_for_a_repository_of_the_list(string $group): void
    {
        foreach (self::requestsOf($group) as $request) {
            $response = $this->githubRequest($request['method'], $request['address'], $request['body']);

            $this->assertSame(200, $response->getStatusCode(), "{$request['command']}: {$response->getContent()}");
        }
    }

    #[DataProvider('commandGroups')]
    public function test_every_command_is_refused_for_another_repository_before_it_is_sent(string $group): void
    {
        $this->repository = 'acme/other';

        foreach (self::requestsOf($group) as $request) {
            $isFree = ! str_contains($request['address'].$request['body'], 'acme')
                && ! str_contains($request['body'], '"ID_');

            if ($isFree) {
                continue;
            }

            [$address, $body] = str_replace(
                ['acme/site', 'acme%2Fsite', '"site"'],
                ['acme/other', 'acme%2Fother', '"other"'],
                [$request['address'], $request['body']],
            );

            $this->assertSame(
                403,
                $this->githubRequest($request['method'], $address, $body)->getStatusCode(),
                "{$request['command']}: {$address} {$body}",
            );
        }

        Http::assertNotSent(static fn (Request $sent): bool => $sent->hasHeader('Authorization')
            && ! str_ends_with($sent->url(), '/user')
            && ! isset($sent->data()['variables']['ids']));
    }

    public function test_it_says_what_follows_on_what(): void
    {
        $types = $this->app->make(GraphqlTypeRegistry::class);

        $this->assertEquals(new Some('Issue*'), $types->targetOf('Repository', 'issues'));
        $this->assertEquals(new Some('Issue'), $types->targetOf('Issue*', 'nodes'));
        $this->assertEquals(new Some(GraphqlTypeRegistry::VALUE), $types->targetOf('Issue', 'title'));
        $this->assertEquals(new None(), $types->targetOf('WorkLink', 'body'));
        $this->assertEquals(new Some('WorkLink'), $types->narrowed('WorkLink', 'Issue'));
        $this->assertEquals(new None(), $types->narrowed('Issue', 'Repository'));
    }

    /**
     * What GitHub gives back: the repository of each id, or nothing.
     *
     * @param  Request  $sent
     * @return array<string, mixed>
     */
    private function responseTo(Request $sent): array
    {
        $ids = $sent->data()['variables']['ids'] ?? [];

        return ['data' => ['nodes' => array_fill(0, count($ids), [
            '__typename' => 'Label',
            'headRepository' => ['nameWithOwner' => $this->repository],
            'repository' => ['nameWithOwner' => $this->repository],
        ])]];
    }

    /**
     * The requests of the commands that begin with the words, each once.
     *
     * @param  string  $group
     * @return array<string, array{command: string, method: string, address: string, body: string}>
     */
    private static function requestsOf(string $group): array
    {
        $requests = [];

        foreach (self::recorded()->commands as $command) {
            if (! str_starts_with("{$command->command} ", "{$group} ")) {
                continue;
            }

            foreach ($command->requests as $request) {
                $body = isset($request->body) ? json_encode($request->body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES) : '';

                $requests["{$request->method} {$request->path} {$body}"] = [
                    'command' => $command->command,
                    'method' => $request->method,
                    'address' => "{$request->host}/{$request->path}",
                    'body' => $body,
                ];
            }
        }

        return $requests;
    }

    /**
     * What was recorded, with the version of the command line.
     */
    private static function recorded(): stdClass
    {
        return json_decode((string) file_get_contents(self::COMMANDS), flags: JSON_THROW_ON_ERROR);
    }
}
