<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Http\Contracts\DnsHostResolver;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Integrations\Enums\ChatAccountAccess;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\EngineTestCase;
use Tests\Support\NamedHostResolver;

/**
 * Sends requests as the GitHub command line does, for an agent in a chat of Ada and Bob where Ada's account is on for
 * acme/site alone.
 *
 * @phpstan-require-extends EngineTestCase
 */
trait CallsGithubApi
{
    use SeedsChatAccounts;

    private string $chatId = '';

    private string $runToken = '';

    /**
     * @var array<string, array<string, mixed>>
     */
    private array $newestResponses = [];

    /**
     * Starts a turn of the agent in a chat with acme/site on its list, while GitHub responds as given.
     *
     * @param  array<string, mixed>  $responses
     */
    private function startListedTurn(array $responses): void
    {
        Bus::fake();

        Http::fake($this->newestResponseTo(...));
        Http::fake([
            'api.github.com/user' => Http::response([
                'id' => 4242,
                'login' => self::FAKE_LOGIN,
            ]),
            ...$responses,
        ]);

        $this->seedAda();

        $this->app->instance(DnsHostResolver::class, new NamedHostResolver([
            'api.github.com' => [self::GITHUB_ADDRESS],
            'files.example' => [self::GITHUB_ADDRESS],
            'uploads.github.com' => [self::GITHUB_ADDRESS],
        ]));

        $this->chatId = $this->chatOf($this->ada, $this->bob);

        $this->setIn($this->chatId, ChatAccountAccess::Chosen);
        $this->listIn($this->chatId, 'acme/site');

        $this->startTurnIn($this->chatId);
    }

    /**
     * Starts a turn of the agent in the chat, which the requests after it come from.
     */
    private function startTurnIn(string $chatId): void
    {
        $this->runToken = "a-run-token-for-{$chatId}";

        $this->dispatch(new CreateDriverRunCommand(
            $this->agent->actorId(),
            $chatId,
            DriverRun::hashOf($this->runToken),
            driver: StreamJsonDriver::class,
            workingFolder: None::create(),
        ));
    }

    /**
     * What the command line gets for a request, the way the front door passes it on.
     *
     * @param  string  $method
     * @param  string  $address
     * @param  string  $body
     * @param  array<string, string>  $headers
     * @return TestResponse
     */
    private function githubRequest(
        string $method,
        string $address,
        string $body = '',
        array $headers = [],
    ): TestResponse {
        return $this->call($method, "/git/github/{$address}", server: [
            'HTTP_AUTHORIZATION' => "token journal:{$this->runToken}",
            'CONTENT_TYPE' => 'application/json; charset=utf-8',
            'CONTENT_LENGTH' => (string) strlen($body),
            ...$headers,
        ], content: $body);
    }

    /**
     * What the command line gets for a GraphQL request.
     *
     * @param  string  $query
     * @param  array<string, mixed>  $variables
     * @return TestResponse
     */
    private function graphqlRequest(string $query, array $variables = []): TestResponse
    {
        return $this->githubRequest('POST', 'api.github.com/graphql', json_encode([
            'query' => $query,
            'variables' => (object) $variables,
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * Has GitHub give this at the address from now on, in the place of what it gave there.
     *
     * @param  string  $address
     * @param  array<string, mixed>  $response
     */
    private function fakeResponse(string $address, array $response): void
    {
        $this->newestResponses = [$address => $response, ...array_diff_key($this->newestResponses, [$address => true])];
    }

    /**
     * What a test gives in the place of the responses of its start.
     */
    private function newestResponseTo(Request $sent): PromiseInterface|null
    {
        foreach ($this->newestResponses as $address => $response) {
            if (Str::is("https://{$address}", $sent->url())) {
                return Http::response($response);
            }
        }

        return null;
    }

    /**
     * The requests that went to GitHub with the key of an account.
     *
     * @return list<string>
     */
    private function requestsWithKey(): array
    {
        return Http::recorded(static fn (Request $sent): bool => $sent->hasHeader('Authorization'))
            ->map(static fn (array $pair): string => "{$pair[0]->method()} {$pair[0]->url()}")
            ->reject(str_ends_with(?, '/user'))
            ->values()
            ->all();
    }
}
