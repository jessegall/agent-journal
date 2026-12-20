<?php

declare(strict_types=1);

namespace Domain\Integrations\RemoteMcp;

use App\Engine\Http\Contracts\PrivateHttpClient;
use App\Engine\Options\Option;
use Domain\Integrations\Data\SavedSignInData;
use Domain\Integrations\Data\SignInCredentialData;
use Laravel\Mcp\Client;
use SensitiveParameter;

/**
 * Opens a connection to a remote MCP server for one piece of work: reading its tools, or one call.
 */
final readonly class RemoteMcpConnector
{
    /**
     * The most seconds everything over one connection takes.
     */
    private const int SECONDS_LIMIT = 20;

    public function __construct(private PrivateHttpClient $http) {}

    /**
     * A client of the server at the url, signed in with the credentials.
     *
     * @param  string  $url
     * @param  list<SignInCredentialData>  $credentials
     * @param  SavedSignInData  $signIn
     * @return Client
     */
    public function connect(string $url, array $credentials, #[SensitiveParameter] SavedSignInData $signIn): Client
    {
        $transport = new PinnedTransport($url, $this->http, microtime(true) + self::SECONDS_LIMIT);

        foreach ($credentials as $credential) {
            foreach (Option::fromArraysValue($signIn->values, $credential->name) as $value) {
                $transport->withHeaders($credential->headersWith($value));
            }
        }

        return new Client($transport);
    }
}
