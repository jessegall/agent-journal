<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Support\Gateways;

use App\Deprecated\Sharing\Contracts\ShareGateway;
use App\Deprecated\Sharing\Enums\GatewayAddressObservation;
use App\Deprecated\Sharing\Exceptions\GatewayOpenFailed;
use App\Deprecated\Sharing\Support\Gateways\Data\GatewayConfigurationPin;
use App\Deprecated\Shell\Attributes\OutsideTheRootFolder;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Enums\Permission;
use App\Deprecated\Support\Files\Enums\RootFolder;
use App\Deprecated\Support\Files\Enums\RootFolderExemption;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Process\InvokedProcess;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpClient;
use Illuminate\Http\Client\Response;
use Illuminate\Process\Factory as Processes;
use Illuminate\Support\Arr;
use App\Deprecated\Sharing\Support\Gateways\GatewayChildren;
use App\Deprecated\Sharing\Support\Gateways\GatewayStarter;
use App\Deprecated\Sharing\Support\Gateways\GatewaySecretStore;
use App\Deprecated\Sharing\Support\Gateways\PublicOriginValidator;
use App\Deprecated\Sharing\Support\Gateways\ChallengeProbe;
use App\Deprecated\Sharing\Support\Gateways\GatewayConfiguration;
use App\Deprecated\Sharing\Support\Gateways\GatewaySetupValidator;
use App\Deprecated\Sharing\Support\Gateways\GatewayOperation;
use App\Deprecated\Sharing\Support\Gateways\GatewayEndpoint;
use App\Deprecated\Sharing\Support\Gateways\GatewayHealth;

/**
 * The ngrok gateway on a fixed HTTPS origin: the pinned ngrok program with its own configuration file, started for the
 * share listener and accepted only when its loopback control API reports the configured origin forwarding to that
 * listener. A random address is never used.
 *
 * @deprecated
 */
final readonly class NgrokGateway implements ShareGateway
{
    public const string KEY = 'ngrok';

    private const int VERSION_SECONDS = 10;

    private const int CONTROL_SECONDS = 2;

    public const string NO_FIXED_ADDRESS = 'No fixed HTTPS address is configured for ngrok; a random address is never used.';

    public const string NO_AUTHTOKEN = 'The ngrok authtoken is not stored for the journal.';

    public function __construct(
        private Processes $processes,
        private HttpClient $http,
        private GatewayChildren $children,
        private GatewayStarter $starts,
        private GatewaySecretStore $secrets,
        private PublicOriginValidator $origins,
        private ChallengeProbe $probe,
        #[Config('journal.sharing.ngrok.binary')]
        private string $binary,
        #[Config('journal.sharing.ngrok.config_dir')]
        private string $configFolder,
        #[Config('journal.sharing.ngrok.control_port')]
        private int $controlPort,
        private FileService $files,
    ) {}

    public function setupValidation(GatewayConfiguration $configuration): GatewaySetupValidator
    {
        if ($this->hasNoExecutableBinary()) {
            return new GatewaySetupValidator(['The ngrok program is not installed at its pinned path.']);
        }

        $problems = $this->configurationProblems($configuration);

        return new GatewaySetupValidator($problems);
    }

    /**
     * @throws GatewayOpenFailed
     */
    public function open(GatewayOperation $operation): GatewayEndpoint
    {
        $configuration = $operation->configuration;
        $settings = $configuration->settings;
        $reference = $this->authtokenReference($configuration);

        if ($this->hasNoAcceptedTunnelOrigin($reference, $settings)) {
            throw GatewayOpenFailed::notReady(self::KEY);
        }

        return $this->openConfiguredTunnel($operation, $reference);
    }

    public function health(GatewayEndpoint $endpoint): GatewayHealth
    {
        return $this->probe->health($endpoint);
    }

    public function close(GatewayEndpoint $endpoint): void
    {
        $this->children->stop($endpoint->processReference);
    }

    /**
     * Whether the control API shows this start's endpoint: confirmed when a tunnel forwards the configured origin to
     * the listener, unexpected when the listener or the origin is forwarded otherwise, and waiting while neither is
     * there yet.
     */
    private function endpointFor(string $upstream, string $publicOrigin): GatewayAddressObservation
    {
        try {
            $response = $this->fetchTunnels();
        } catch (ConnectionException) {
            return GatewayAddressObservation::Waiting;
        }

        foreach ($response->collect('tunnels') as $tunnel) {
            $forwardsHere = self::isUpstream(Arr::string($tunnel, 'config.addr'), $upstream);
            $claimsOrigin = $this->origins->accepts(Arr::string($tunnel, 'public_url'), $publicOrigin);

            if ($this->isUnrelatedTunnel($forwardsHere, $claimsOrigin)) {
                continue;
            }

            if ($this->isMatchingTunnel($forwardsHere, $claimsOrigin)) {
                return GatewayAddressObservation::Confirmed;
            }

            return GatewayAddressObservation::Unexpected;
        }

        return GatewayAddressObservation::Waiting;
    }

    /**
     * The tunnels the control API lists.
     *
     * @throws ConnectionException
     */
    private function fetchTunnels(): Response
    {
        return $this->http->timeout(self::CONTROL_SECONDS)->get("http://127.0.0.1:{$this->controlPort}/api/tunnels");
    }

    private static function isUpstream(string $address, string $upstream): bool
    {
        return in_array($address, [$upstream, "http://{$upstream}"], true);
    }

    /**
     * Writes the journal's own ngrok configuration and returns its path: the authtoken, the control API on loopback,
     * no inspection database and no log.
     */
    private function writeConfiguration(string $authtoken): string
    {
        $file = $this->files->pathIn(RootFolder::SharingTunnels, $this->configFolder)->child('ngrok.yml');
        $quotedAuthtoken = json_encode($authtoken, JSON_THROW_ON_ERROR);

        $this->files->write($file, <<<YAML
            version: "2"
            authtoken: {$quotedAuthtoken}
            web_addr: 127.0.0.1:{$this->controlPort}
            inspect_db_size: -1
            log: false

            YAML, Permission::OwnerOnly);

        return $this->files->realPath($file);
    }

    private function authtokenReference(GatewayConfiguration $configuration): string|null
    {
        foreach ($configuration->settings->secretReferences as $reference) {
            if ($this->secrets->has($reference)) {
                return $reference;
            }
        }

        return null;
    }

    private function isExpectedVersion(string $expected): bool
    {
        $version = $this->processes->newPendingProcess()->timeout(self::VERSION_SECONDS)->env(
            ['HOME' => $this->configFolder],
        )->run([$this->binary, 'version'])->output();

        return str_contains($version, $expected);
    }

    private function openConfiguredTunnel(GatewayOperation $operation, string $reference): GatewayEndpoint
    {
        $settings = $operation->configuration->settings;
        $authtoken = $this->secrets->read($reference);
        $configFile = $this->writeConfiguration($authtoken);
        $upstream = "127.0.0.1:{$settings->listenerPort}";

        $child = $this->startTunnel($upstream, $settings->publicOrigin, $configFile);

        return $this->starts->open(
            self::KEY,
            $operation,
            $child,
            fn () => $this->endpointFor($upstream, $settings->publicOrigin),
        );
    }

    private function startTunnel(string $upstream, string $publicOrigin, string $configFile): InvokedProcess
    {
        return $this->processes->newPendingProcess()->timeout(0)->env(['HOME' => $this->configFolder])
            ->start(
                [$this->binary, 'http', $upstream, "--url={$publicOrigin}", "--config={$configFile}", '--log=false'],
            );
    }

    /** @return list<string> */
    private function configurationProblems(GatewayConfiguration $configuration): array
    {
        $settings = $configuration->settings;
        $problems = [];

        if ($this->hasInvalidPublicOrigin($settings)) {
            $problems[] = self::NO_FIXED_ADDRESS;
        }

        if ($this->authtokenReference($configuration) === null) {
            $problems[] = self::NO_AUTHTOKEN;
        }

        if (! $this->files->isFolder($this->files->pathIn(RootFolder::SharingTunnels, $this->configFolder))) {
            $problems[] = "The journal's ngrok configuration folder does not exist.";
        }

        if (! $this->isExpectedVersion($settings->executableVersion)) {
            $problems[] = "The ngrok program is not version {$settings->executableVersion}.";
        }

        return $problems;
    }

    #[OutsideTheRootFolder(RootFolderExemption::GatewayBinary)]
    private function hasNoExecutableBinary(): bool
    {
        return ! is_file($this->binary) || ! is_executable($this->binary);
    }

    /** @phpstan-assert-if-false !=null $reference */
    private function hasNoAcceptedTunnelOrigin(
        string|null $reference,
        GatewayConfigurationPin $settings,
    ): bool {
        return $reference === null || ! $this->origins->accepts($settings->publicOrigin, $settings->publicOrigin);
    }

    private function isUnrelatedTunnel(bool $forwardsHere, bool $claimsOrigin): bool
    {
        return ! $forwardsHere && ! $claimsOrigin;
    }

    private function isMatchingTunnel(bool $forwardsHere, bool $claimsOrigin): bool
    {
        return $forwardsHere && $claimsOrigin;
    }

    private function hasInvalidPublicOrigin(GatewayConfigurationPin $settings): bool
    {
        return ! str_starts_with($settings->publicOrigin, 'https://')
            || ! $this->origins->accepts($settings->publicOrigin, $settings->publicOrigin);
    }
}
