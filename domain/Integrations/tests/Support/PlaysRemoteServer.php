<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\EngineTestCase;

/**
 * Plays an MCP server with two tools, which may want a sign-in on its own page first.
 *
 * @phpstan-require-extends EngineTestCase
 */
trait PlaysRemoteServer
{
    /**
     * The tokens the server no longer takes, though they have not ended.
     *
     * @var list<string>
     */
    private array $turnedDownTokens = [];

    private int $refreshStatus = 200;

    private int $discoveryStatus = 200;

    private bool $refreshConnectionFails = false;

    use SeedsServices;

    /**
     * The token the server gives first.
     */
    protected const string FIRST_TOKEN = 'fake-first-token-for-tests';

    /**
     * The token the server gives when the first one ended.
     */
    protected const string NEXT_TOKEN = 'fake-next-token-for-tests';

    /**
     * The tools of the server, which a test may change.
     *
     * @var list<array<string, mixed>>
     */
    protected array $tools = [
        [
            'name' => 'forecast',
            'title' => 'Read the forecast',
            'annotations' => ['readOnlyHint' => true],
            'inputSchema' => [
                'type' => 'object',
                'required' => ['city'],
                'properties' => ['city' => ['type' => 'string']],
            ],
        ],
        [
            'name' => 'create_alert',
            'inputSchema' => ['type' => 'object'],
        ],
    ];

    /**
     * Answers for the server; with a sign-in, only to who brings a token it gave.
     *
     * @param  bool  $wantsSignIn
     * @param  Option<array<string, mixed>>  $openSignIn  what its sign-in says about itself otherwise, for a server that
     *                                                    shows its tools to anyone and names a sign-in
     */
    protected function playServer(bool $wantsSignIn = false, Option $openSignIn = new None()): void
    {
        $login = 'https://login.weather.example';

        Http::fake([
            'tools.weather.example/mcp' => fn (Request $request): PromiseInterface => (
                $wantsSignIn || ($openSignIn->isDefined() && ($request->data()['method'] ?? '') === 'tools/call')
            ) && ! $this->isSigned($request)
                ? Http::response('', 401, ['WWW-Authenticate' => 'Bearer'])
                : $this->serverResponse($request),
            'tools.weather.example/.well-known/oauth-protected-resource*' => $wantsSignIn || $openSignIn->isDefined()
                ? Http::response([
                    'resource' => self::SERVER_URL,
                    'authorization_servers' => [$openSignIn->isDefined() ? "{$login}/" : $login],
                ])
                : Http::response('', 404),
            'tools.weather.example/.well-known/*' => Http::response('', 404),
            'login.weather.example/.well-known/*' => function () use ($login, $openSignIn): PromiseInterface {
                if ($this->discoveryStatus !== 200) {
                    return Http::response('', $this->discoveryStatus);
                }

                return Http::response([
                    'issuer' => $login,
                    'authorization_endpoint' => "{$login}/authorize",
                    'token_endpoint' => "{$login}/token",
                    'registration_endpoint' => "{$login}/register",
                    'response_types_supported' => ['code'],
                    'code_challenge_methods_supported' => ['S256'],
                    'token_endpoint_auth_methods_supported' => ['none'],
                    ...$openSignIn->getOrElse([]),
                ]);
            },
            'login.weather.example/register' => Http::response([
                'client_id' => 'journal-of-the-tests',
                'token_endpoint_auth_method' => 'none',
            ], 201),
            'login.weather.example/token' => function (Request $request): PromiseInterface {
                if ($request['grant_type'] === 'refresh_token' && $this->refreshConnectionFails) {
                    throw new ConnectionException('The token service did not answer.');
                }

                if ($request['grant_type'] === 'refresh_token' && $this->refreshStatus !== 200) {
                    return Http::response('', $this->refreshStatus);
                }

                $accessToken = $request['grant_type'] === 'refresh_token' ? self::NEXT_TOKEN : self::FIRST_TOKEN;

                return Http::response([
                    'access_token' => $accessToken,
                    'token_type' => 'Bearer',
                    'refresh_token' => 'fake-refresh-token-for-tests',
                    'expires_in' => 36_000,
                ]);
            },
        ]);
    }

    /**
     * Whether the request brings a token the server gave.
     */
    private function isSigned(Request $request): bool
    {
        $tokens = array_diff([self::FIRST_TOKEN, self::NEXT_TOKEN], $this->turnedDownTokens);

        return array_any(
            $tokens,
            static fn (string $token): bool => $request->hasHeader('Authorization', "Bearer {$token}"),
        );
    }

    /**
     * The server's answer to a message.
     */
    private function serverResponse(Request $request): PromiseInterface
    {
        $message = $request->data();

        $result = match ($message['method']) {
            'initialize' => [
                'protocolVersion' => '2025-11-25',
                'capabilities' => ['tools' => ['listChanged' => false]],
                'serverInfo' => [
                    'name' => 'weather-tools',
                    'title' => 'Weather tools',
                    'version' => '1.0.0',
                ],
            ],
            'tools/list' => ['tools' => $this->tools],
            'tools/call' => [
                'content' => [[
                    'type' => 'text',
                    'text' => "Sunny in {$message['params']['arguments']['city']}",
                ]],
                'isError' => false,
            ],
            default => [],
        };

        if ($result === []) {
            if (array_key_exists('id', $message)) {
                return Http::response([
                    'jsonrpc' => '2.0',
                    'id' => $message['id'],
                    'error' => [
                        'code' => -32601,
                        'message' => 'Method not found',
                    ],
                ]);
            }

            return Http::response('', 202);
        }

        return Http::response([
            'jsonrpc' => '2.0',
            'id' => $message['id'],
            'result' => $result,
        ]);
    }
}
