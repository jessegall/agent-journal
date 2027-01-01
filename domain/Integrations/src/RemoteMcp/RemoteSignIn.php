<?php

declare(strict_types=1);

namespace Domain\Integrations\RemoteMcp;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Data\GivenClientData;
use Domain\Integrations\Data\SavedSignInData;
use Domain\Integrations\Data\SignInCredentialData;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Integrations\Exceptions\RemoteMcpRefused;
use Domain\Integrations\Support\InstallationAddress;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\Client\ConnectionException;
use Laravel\Mcp\Client\OAuth\AuthServerMetadata;
use Laravel\Mcp\Client\OAuth\OAuthClient;
use Laravel\Mcp\Client\OAuth\OAuthConfig;
use Laravel\Mcp\Exceptions\ClientException;

/**
 * Signs in to a remote MCP server the way the server itself offers: in its own page, after which the journal holds a
 * token it can renew.
 */
#[Scoped]
final readonly class RemoteSignIn
{
    /**
     * The name of the token among the credentials of a sign-in.
     */
    public const string TOKEN = 'token';

    /**
     * The host of Google's sign-in page.
     */
    private const string GOOGLE_HOST = 'accounts.google.com';

    /**
     * What Google requires before it gives a token that can be renewed.
     */
    private const string GOOGLE_RENEWAL = '&access_type=offline&prompt=consent';

    public function __construct(private InstallationAddress $address) {}

    /**
     * Where the server's own sign-in sends the browser back to.
     */
    public function returnAddress(): string
    {
        return $this->address->route('integrations.remote-sign-in.return');
    }

    /**
     * What the server says about its own sign-in; none when it names none.
     *
     * @param  string  $url
     * @return Option<AuthServerMetadata>
     */
    public function offeredBy(string $url): Option
    {
        try {
            return new Some(new SignInDiscovery()->discover($url)->server);
        } catch (ClientException) {
            return new None();
        }
    }

    /**
     * What a request to a remote server signs in with: a token, pasted or given by the server's own sign-in.
     */
    public static function credential(): SignInCredentialData
    {
        return SignInCredentialData::token(self::TOKEN);
    }

    /**
     * The page of the server's sign-in, for the browser of the request; only that browser can finish it.
     *
     * @param  string  $url
     * @param  Option<GivenClientData>  $givenClient  the client the user made there; none when the journal makes its own
     * @return string
     *
     * @throws RemoteMcpRefused when the server offers no sign-in the journal can use
     */
    public function pageFor(string $url, Option $givenClient = new None()): string
    {
        try {
            $page = $this->clientOf($url, givenClient: $givenClient)->redirect()->getTargetUrl();
        } catch (ClientException $failed) {
            throw RemoteMcpRefused::signInFailed($failed);
        }

        if (parse_url($page, PHP_URL_HOST) === self::GOOGLE_HOST) {
            return $page.self::GOOGLE_RENEWAL;
        }

        return $page;
    }

    /**
     * The sign-in the browser came back with.
     *
     * @param  string  $url
     * @return SavedSignInData
     *
     * @throws RemoteMcpRefused when the user refused, or the answer is not of the sign-in that was started
     */
    public function finish(string $url): SavedSignInData
    {
        try {
            return SavedSignInData::ofTokens(self::TOKEN, $this->clientOf($url)->exchangeCallback());
        } catch (ClientException $failed) {
            throw RemoteMcpRefused::signInFailed($failed);
        }
    }

    /**
     * The sign-in with a new token in the place of the one that ended.
     *
     * @param  string  $url
     * @param  SavedSignInData  $signIn
     * @return SavedSignInData
     *
     * @throws ActionRefused when the server no longer renews it, or does not answer
     */
    public function renew(string $url, SavedSignInData $signIn): SavedSignInData
    {
        $grant = $signIn->grant->getOrThrow(ActionRefused::signedOut());
        $refreshToken = $grant->refreshToken->getOrThrow(ActionRefused::signedOut());
        $discovery = new SignInDiscovery();

        try {
            $tokens = $this->clientOf($url, $discovery)->refreshCredentials(
                $refreshToken,
                $grant->clientId,
                $grant->clientSecret->getOrElse(null),
                $grant->authMethod,
            );
        } catch (ClientException|ConnectionException $failed) {
            if ($discovery->isTokenRefused()) {
                throw ActionRefused::signedOut($failed);
            }

            throw ActionRefused::unreachable($failed);
        }

        $tokens->refreshToken ??= $refreshToken;

        return SavedSignInData::ofTokens(self::TOKEN, $tokens);
    }

    /**
     * The client that signs in at the server.
     *
     * @param  string  $url
     * @param  SignInDiscovery  $discovery
     * @param  Option<GivenClientData>  $givenClient
     * @return OAuthClient
     */
    private function clientOf(
        string $url,
        SignInDiscovery $discovery = new SignInDiscovery(),
        Option $givenClient = new None(),
    ): OAuthClient {
        $name = $givenClient->map(static fn (GivenClientData $client): string => $client->name);
        $secret = $givenClient->flatMap(static fn (GivenClientData $client): Option => $client->secret);
        $scopes = $givenClient->flatMap(static fn (GivenClientData $client): Option => $client->scopes);

        $config = new OAuthConfig(
            clientId: $name->getOrElse(null),
            clientSecret: $secret->getOrElse(null),
            scope: $scopes->getOrElse(null),
            redirectUri: $this->returnAddress(),
        );

        return new OAuthClient($config, $url, discovery: $discovery);
    }
}
