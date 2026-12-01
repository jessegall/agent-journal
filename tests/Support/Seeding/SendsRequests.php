<?php

declare(strict_types=1);

namespace Tests\Support\Seeding;

use App\Actors\Contracts\CurrentActorSetter;
use App\Sessions\AgentClientSettings;
use App\Support\AgentContext;
use Closure;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\Fixtures\Agents\TestStart;

/**
 * How the journal fixture reaches the journal over HTTP: a named web route as the signed-in user or a guest, a call an
 * agent's start signs or a call a host signs. Each request starts with nothing bound but who it signs in as, and puts
 * the selection in place back afterwards.
 */
trait SendsRequests
{
    private const string MCP_ROUTE = '/agent/mcp/v1';

    /**
     * A GET of the named route as the user in place, or as a guest after asGuest(), with the payload as form data.
     *
     * @param  array<string, mixed>  $parameters
     * @param  array<string, mixed>  $query
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $headers
     * @return TestResponse<Response>
     */
    public function get(
        string $name,
        array $parameters = [],
        array $query = [],
        array $payload = [],
        array $headers = [],
    ): TestResponse {
        return $this->sendForm('GET', $name, $parameters, $query, $payload, $headers);
    }

    /**
     * A POST to the named route as the user in place, or as a guest after asGuest(), with the payload as form data.
     *
     * @param  array<string, mixed>  $parameters
     * @param  array<string, mixed>  $query
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $headers
     * @return TestResponse<Response>
     */
    public function post(
        string $name,
        array $parameters = [],
        array $query = [],
        array $payload = [],
        array $headers = [],
    ): TestResponse {
        return $this->sendForm('POST', $name, $parameters, $query, $payload, $headers);
    }

    /**
     * A PUT to the named route as the user in place, or as a guest after asGuest(), with the payload as form data.
     *
     * @param  array<string, mixed>  $parameters
     * @param  array<string, mixed>  $query
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $headers
     * @return TestResponse<Response>
     */
    public function put(
        string $name,
        array $parameters = [],
        array $query = [],
        array $payload = [],
        array $headers = [],
    ): TestResponse {
        return $this->sendForm('PUT', $name, $parameters, $query, $payload, $headers);
    }

    /**
     * A PATCH to the named route as the user in place, or as a guest after asGuest(), with the payload as form data.
     *
     * @param  array<string, mixed>  $parameters
     * @param  array<string, mixed>  $query
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $headers
     * @return TestResponse<Response>
     */
    public function patch(
        string $name,
        array $parameters = [],
        array $query = [],
        array $payload = [],
        array $headers = [],
    ): TestResponse {
        return $this->sendForm('PATCH', $name, $parameters, $query, $payload, $headers);
    }

    /**
     * A DELETE of the named route as the user in place, or as a guest after asGuest(), with the payload as form data.
     *
     * @param  array<string, mixed>  $parameters
     * @param  array<string, mixed>  $query
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $headers
     * @return TestResponse<Response>
     */
    public function delete(
        string $name,
        array $parameters = [],
        array $query = [],
        array $payload = [],
        array $headers = [],
    ): TestResponse {
        return $this->sendForm('DELETE', $name, $parameters, $query, $payload, $headers);
    }

    /**
     * @param  array<string, mixed>  $parameters
     * @param  array<string, mixed>  $query
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $headers
     * @return TestResponse<Response>
     */
    private function sendForm(
        string $method,
        string $name,
        array $parameters,
        array $query,
        array $payload,
        array $headers,
    ): TestResponse {
        $uri = self::uriOf($name, $parameters, $query);

        return $this->sendAsUser(fn () => $this->test->call($method, $uri, $payload, server: self::serverOf($headers)));
    }

    /**
     * The named route as the user in place, or as a guest, with the payload as JSON.
     *
     * @param  array<string, mixed>  $parameters
     * @param  array<string, mixed>  $query
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $headers
     * @return TestResponse<Response>
     */
    public function jsonRoute(
        string $method,
        string $name,
        array $parameters = [],
        array $query = [],
        array $payload = [],
        array $headers = [],
    ): TestResponse {
        $uri = self::uriOf($name, $parameters, $query);

        return $this->sendAsUser(fn () => $this->test->json($method, $uri, $payload, $headers));
    }

    /**
     * A call the start sends with the token it was issued, the named one or a TestStart the test made, with
     * exactly this method, target and body.
     *
     * @param  array<string, mixed>|string|null  $body  an array is sent as JSON, a string as it is
     * @param  array<string, string>  $headers  more request headers, by their server key, over the signed ones
     * @return TestResponse<Response>
     */
    public function agentCall(
        TestStart|string $start,
        string $method,
        string $target,
        array|string|null $body = null,
        array $headers = [],
    ): TestResponse {
        $content = self::contentOf($body);
        $server = [...$this->signerOf($start)->serverHeaders(), ...$headers];

        return $this->sendSigned(fn () => $this->test->call($method, $target, server: $server, content: $content));
    }

    /**
     * A tools/call frame for the tool, signed by the named start, under its own JSON-RPC id.
     *
     * @param  array<string, mixed>  $arguments
     * @param  array<string, string>  $headers
     * @return TestResponse<Response>
     */
    public function mcpTool(
        TestStart|string $start,
        string $tool,
        array $arguments = [],
        int|string $rpcId = 1,
        array $headers = [],
    ): TestResponse {
        $frame = json_encode([
            'jsonrpc' => '2.0',
            'id' => $rpcId,
            'method' => 'tools/call',
            'params' => ['name' => $tool, 'arguments' => (object) $arguments],
        ], JSON_THROW_ON_ERROR);

        return $this->mcpFrame($start, $frame, $headers);
    }

    /**
     * Any frame to the MCP route as it is written, signed by the named start: discovery, resources or a frame of its
     * own id.
     *
     * @param  array<string, string>  $headers
     * @return TestResponse<Response>
     */
    public function mcpFrame(
        TestStart|string $start,
        string $frame,
        array $headers = [],
    ): TestResponse {
        return $this->agentCall($start, 'POST', self::MCP_ROUTE, $frame, $headers);
    }

    /**
     * A JSON-RPC request of the method to the MCP route, signed by the start, under id 1.
     *
     * @param  array<string, mixed>  $params
     * @param  array<string, string>  $headers
     * @return TestResponse<Response>
     */
    public function mcpRequest(
        TestStart|string $start,
        string $method,
        array $params = [],
        array $headers = [],
    ): TestResponse {
        $frame = json_encode(
            ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => (object) $params],
            JSON_THROW_ON_ERROR,
        );

        return $this->mcpFrame($start, $frame, $headers);
    }

    /**
     * Sends the agent's console commands as the start, through the application's own HTTP kernel, signing with its
     * pin; a token names another credential to sign with.
     */
    public function relayAgentCommands(TestStart|string $start, string|null $token = null): self
    {
        $signer = $this->signerOf($start);
        $settings = new AgentClientSettings('http://journal.test', $token ?? $signer->token, $signer->pin());
        $this->app->instance(AgentClientSettings::class, $settings);
        Http::fake(function (Request $request) {
            $server = ['CONTENT_TYPE' => 'application/json'];

            foreach ($request->headers() as $name => $values) {
                $server[self::serverKey($name)] = $values[0];
            }

            $path = (string) parse_url($request->url(), PHP_URL_PATH);
            $response = $this->sendSigned(
                fn () => $this->test->call('POST', $path, server: $server, content: $request->body()),
            );

            return Http::response((string) $response->getContent(), $response->getStatusCode());
        });

        return $this;
    }

    private function signerOf(TestStart|string $start): TestStart
    {
        return $start instanceof TestStart ? $start : $this->testStartCalled($start);
    }

    /**
     * Sends with only the signed-in user of the selection in place: no agent, no actor and no scoped binding.
     *
     * @param  Closure(): TestResponse<Response>  $send
     * @return TestResponse<Response>
     */
    private function sendAsUser(Closure $send): TestResponse
    {
        $this->app->forgetScopedInstances();
        $this->app->forgetInstance(AgentContext::class);
        $this->app->make(CurrentActorSetter::class)->clear();

        try {
            return $send();
        } finally {
            $this->requests->reselect();
        }
    }

    /**
     * Sends a signed call with nothing in place at all, so only the signature can say who calls.
     *
     * @param  Closure(): TestResponse<Response>  $send
     * @return TestResponse<Response>
     */
    private function sendSigned(Closure $send): TestResponse
    {
        return $this->sendAsUser(function () use ($send): TestResponse {
            $this->app->make(AuthFactory::class)->guard()->forgetUser();

            return $send();
        });
    }

    /**
     * @param  array<string, mixed>  $parameters
     * @param  array<string, mixed>  $query
     */
    private static function uriOf(string $name, array $parameters, array $query): string
    {
        $uri = route($name, $parameters, absolute: false);

        return $query === [] ? $uri : $uri.'?'.http_build_query($query);
    }

    /**
     * @param  array<string, mixed>|string|null  $body
     */
    private static function contentOf(array|string|null $body): string
    {
        return match (true) {
            $body === null => '',
            is_string($body) => $body,
            default => json_encode((object) $body, JSON_THROW_ON_ERROR),
        };
    }

    /**
     * @param  array<string, string>  $headers
     * @return array<string, string>
     */
    private static function serverOf(array $headers): array
    {
        $server = [];

        foreach ($headers as $name => $value) {
            $server[self::serverKey($name)] = $value;
        }

        return $server;
    }

    private static function serverKey(string $header): string
    {
        $key = strtoupper(str_replace('-', '_', $header));

        return in_array($key, ['CONTENT_TYPE', 'CONTENT_LENGTH'], true) ? $key : "HTTP_{$key}";
    }
}
