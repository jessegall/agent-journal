<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Http\Exceptions\PublicAddressRefused;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Data\SavedSignInData;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Data\ServiceReadingData;
use Domain\Integrations\Data\SignInChoiceData;
use Domain\Integrations\Enums\IntegrationSource;
use Domain\Integrations\Exceptions\RemoteMcpRefused;
use Domain\Integrations\Exceptions\SpecificationRefused;
use Domain\Integrations\OpenApi\OpenApiReader;
use Domain\Integrations\RemoteMcp\RemoteSignIn;
use Domain\Integrations\RemoteMcp\RemoteToolReader;
use Laravel\Mcp\Client\OAuth\AuthServerMetadata;
use SensitiveParameter;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads what a service offers from what its owner gave: the text or the address of a spec, or the address of an MCP
 * server.
 */
#[Scoped]
final readonly class ServiceReader
{
    public function __construct(
        private SpecificationDownloader $downloads,
        private OpenApiReader $specs,
        private RemoteToolReader $tools,
        private RemoteSignIn $remote,
        private LinkedKeyReader $keys,
    ) {}

    /**
     * The service of the spec, which is given as its text or as the https address it stands at.
     *
     * @param  string  $given
     * @param  Option<string>  $address  the address of the service itself, when the owner names it
     * @return ServiceReadingData
     *
     * @throws PublicAddressRefused
     * @throws SpecificationRefused
     */
    public function readSpecification(string $given, Option $address = new None()): ServiceReadingData
    {
        $isAddress = str_starts_with($given, 'https://') && preg_match('/\s/', $given) === 0;

        if (! $isAddress) {
            return $this->specs->read($given, address: $address);
        }

        return $this->specs->read($this->downloads->textAt($given), new Some($given), $address);
    }

    /**
     * The service of the MCP server at the address, read without a sign-in. One that wants a sign-in first is given
     * without its tools, and one that shows its tools to anyone is still signed in to when it names a sign-in.
     *
     * @param  string  $url
     * @return ServiceReadingData
     *
     * @throws RemoteMcpRefused
     */
    public function readServer(string $url): ServiceReadingData
    {
        $nobody = SavedSignInData::from(['values' => []]);

        try {
            return $this->withNamedSignIn($this->tools->read($url, [], $nobody));
        } catch (RemoteMcpRefused $refused) {
            if ($refused->refusal !== RemoteMcpRefused::SIGN_IN_NEEDED) {
                throw $refused;
            }
        }

        return ServiceReadingData::from([
            'source' => IntegrationSource::Mcp,
            'name' => (string) parse_url($url, PHP_URL_HOST),
            'destination' => $url,
            'signIns' => [SignInChoiceData::of([RemoteSignIn::credential()])],
            'needsGivenClient' => $this->remote->offeredBy($url)->filter(self::makesNoClients(...))->isDefined(),
        ]);
    }

    /**
     * The service with the sign-in its server names; as it was read when the server names none.
     */
    private function withNamedSignIn(ServiceReadingData $reading): ServiceReadingData
    {
        $choice = SignInChoiceData::of([RemoteSignIn::credential()]);

        return $this->remote->offeredBy($reading->destination)
            ->map(static fn (AuthServerMetadata $server): ServiceReadingData => $reading->signingInWith(
                $choice,
                self::makesNoClients($server),
            ))
            ->getOrElse($reading);
    }

    /**
     * Whether the journal cannot make its own client at the sign-in, so the user has to.
     */
    private static function makesNoClients(AuthServerMetadata $server): bool
    {
        return $server->registrationEndpoint === null;
    }

    /**
     * The service of the MCP server at the address with its tools, read with the sign-in.
     *
     * @param  string  $url
     * @param  SavedSignInData  $signIn
     * @return ServiceReadingData
     *
     * @throws RemoteMcpRefused
     */
    public function readServerWith(string $url, #[SensitiveParameter] SavedSignInData $signIn): ServiceReadingData
    {
        return $this->tools->read($url, [RemoteSignIn::credential()], $this->keys->filledIn($signIn));
    }

    /**
     * The draft of an MCP server with its tools, read with the sign-in.
     *
     * @param  ServiceDraftData  $draft
     * @param  SavedSignInData  $signIn
     * @return ServiceDraftData
     *
     * @throws RemoteMcpRefused
     */
    public function withTools(ServiceDraftData $draft, #[SensitiveParameter] SavedSignInData $signIn): ServiceDraftData
    {
        return $draft->withReading($this->readServerWith($draft->destination(), $signIn));
    }
}
