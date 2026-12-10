<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Support\Gateways;

use App\Deprecated\Sharing\Contracts\ShareGateway;
use App\Deprecated\Sharing\Enums\GatewayAddressObservation;
use App\Deprecated\Sharing\Exceptions\GatewayOpenFailed;
use App\Deprecated\Sharing\Exceptions\TunlerStatusUnreadable;
use App\Deprecated\Shell\Attributes\OutsideTheRootFolder;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Enums\RootFolder;
use App\Deprecated\Support\Files\Enums\RootFolderExemption;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Process\InvokedProcess;
use Illuminate\Process\Factory as Processes;
use App\Deprecated\Sharing\Support\Gateways\GatewayChildren;
use App\Deprecated\Sharing\Support\Gateways\GatewayStarter;
use App\Deprecated\Sharing\Support\Gateways\PublicOriginValidator;
use App\Deprecated\Sharing\Support\Gateways\ChallengeProbe;
use App\Deprecated\Sharing\Support\Gateways\GatewayConfiguration;
use App\Deprecated\Sharing\Support\Gateways\GatewaySetupValidator;
use App\Deprecated\Sharing\Support\Gateways\GatewayOperation;
use App\Deprecated\Sharing\Support\Gateways\GatewayEndpoint;
use App\Deprecated\Sharing\Support\Gateways\GatewayHealth;
use App\Deprecated\Sharing\Support\Gateways\TunlerStatus;

/**
 * The Tunler gateway: the pinned tunler program run with the journal's own configuration folder, opened as
 * tunler <port> --domain=<subdomain> --inspect=0, its address taken only from that start's own "tunnel up" line and
 * accepted only as the configured HTTPS origin. It never repeats a line the program printed.
 *
 * @deprecated
 */
final readonly class TunlerGateway implements ShareGateway
{
    public const string KEY = 'tunler';

    private const int STATUS_SECONDS = 10;

    private const string CONNECTED_PREFIX = 'tunnel up: ';

    public const string NOT_INSTALLED = 'The tunler program is not installed at its pinned path.';

    public const string NO_SUBDOMAIN = 'No subdomain is set for Tunler (journal.tunnels.tunler.subdomain).';

    public const string NOT_LOGGED_IN = 'The journal is not logged in to Tunler.';

    public function __construct(
        private Processes $processes,
        private GatewayChildren $children,
        private GatewayStarter $starts,
        private PublicOriginValidator $origins,
        private ChallengeProbe $probe,
        #[Config('journal.sharing.tunler.binary')]
        private string $binary,
        #[Config('journal.sharing.tunler.config_dir')]
        private string $configFolder,
        #[Config('journal.sharing.tunler.subdomain')]
        private string|null $subdomain,
        private FileService $files,
    ) {}

    public function setupValidation(GatewayConfiguration $configuration): GatewaySetupValidator
    {
        if ($this->hasNoExecutableBinary()) {
            return new GatewaySetupValidator([self::NOT_INSTALLED]);
        }

        $problems = $this->configurationProblems($configuration);

        return $this->validateLogin($configuration, $problems);
    }

    /**
     * The problem of a tunler program at another version than the pinned one.
     */
    public static function otherVersion(string $pinned): string
    {
        return "The tunler program is not version {$pinned}.";
    }

    /**
     * The problem of a Tunler login to another host than the configured one.
     */
    public static function otherHost(string $configured): string
    {
        return "Tunler is logged in to another host than {$configured}.";
    }

    /**
     * @throws GatewayOpenFailed
     */
    public function open(GatewayOperation $operation): GatewayEndpoint
    {
        $settings = $operation->settings();

        if (! $this->hasSubdomain()) {
            throw GatewayOpenFailed::notReady(self::KEY);
        }

        $child = $this->processes->newPendingProcess()->env($this->environment())->timeout(0)
            ->start([$this->binary, (string) $settings->listenerPort, "--domain={$this->subdomain}", '--inspect=0']);

        return $this->starts->open(
            self::KEY,
            $operation,
            $child,
            fn (InvokedProcess $started) => $this->lookAt(
                $started->latestOutput(),
                $settings->publicOrigin,
                $settings->providerHost,
            ),
        );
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
     * What the start's newest output says: nothing yet, the configured origin, or another address.
     */
    private function lookAt(string $output, string $publicOrigin, string $providerHost): GatewayAddressObservation
    {
        $address = $this->addressIn($output);

        if ($address === null) {
            return GatewayAddressObservation::Waiting;
        }

        if ($this->isExpectedOrigin(
            $address,
            $publicOrigin,
            $providerHost,
        )) {
            return GatewayAddressObservation::Confirmed;
        }

        return GatewayAddressObservation::Unexpected;
    }

    /**
     * The address of the newest "tunnel up" line in the start's own output, without the rest of the line.
     */
    private function addressIn(string $output): string|null
    {
        $address = null;

        foreach (explode("\n", $output) as $line) {
            $at = strpos($line, self::CONNECTED_PREFIX);

            if ($at !== false) {
                $address = strtok(substr($line, $at + strlen(self::CONNECTED_PREFIX)), ' ') ?: null;
            }
        }

        return $address;
    }

    /**
     * Only the configured origin, on the exact subdomain of the provider host.
     */
    private function isExpectedOrigin(string $address, string $publicOrigin, string $providerHost): bool
    {
        return $this->origins->accepts(
            $address,
            $publicOrigin,
        ) && parse_url($address, PHP_URL_HOST) === "{$this->subdomain}.{$providerHost}";
    }

    /**
     * @param  list<string>  $arguments
     */
    private function run(array $arguments): string
    {
        return $this->processes->newPendingProcess()->env($this->environment())->timeout(self::STATUS_SECONDS)->run(
            [$this->binary, ...$arguments],
        )->output();
    }

    /**
     * The journal's own configuration folder for tunler, instead of any user's.
     *
     * @return array<string, string>
     */
    private function environment(): array
    {
        return [
            'XDG_CONFIG_HOME' => $this->configFolder,
            'HOME' => $this->configFolder,
        ];
    }

    private function hasSubdomain(): bool
    {
        return $this->subdomain !== null && $this->subdomain !== '';
    }

    /**
     * @param  list<string>  $problems
     */
    private function validateLogin(GatewayConfiguration $configuration, array $problems): GatewaySetupValidator
    {
        try {
            $status = TunlerStatus::fromOutput($this->run(['status', '--json']));
        } catch (TunlerStatusUnreadable) {
            return new GatewaySetupValidator([...$problems, 'Tunler did not report its login status.']);
        }

        if (! $this->isLoggedIn($status)) {
            $problems[] = self::NOT_LOGGED_IN;
        }

        if ($this->hasDifferentHost($status, $configuration)) {
            $problems[] = self::otherHost($configuration->settings->providerHost);
        }

        return new GatewaySetupValidator($problems);
    }

    /** @return list<string> */
    private function configurationProblems(GatewayConfiguration $configuration): array
    {
        $problems = [];

        if (! $this->files->isFolder($this->files->pathIn(RootFolder::SharingTunnels, $this->configFolder))) {
            $problems[] = "The journal's tunler configuration folder does not exist.";
        }

        if (! $this->hasSubdomain()) {
            $problems[] = self::NO_SUBDOMAIN;
        }

        if (! $this->reportsConfiguredVersion($configuration)) {
            $problems[] = self::otherVersion($configuration->settings->executableVersion);
        }

        return $problems;
    }

    private function reportsConfiguredVersion(GatewayConfiguration $configuration): bool
    {
        return str_contains($this->run(['version']), $configuration->settings->executableVersion);
    }

    private function hasDifferentHost(
        TunlerStatus $status,
        GatewayConfiguration $configuration,
    ): bool {
        return $status->host !== $configuration->settings->providerHost;
    }

    #[OutsideTheRootFolder(RootFolderExemption::GatewayBinary)]
    private function hasNoExecutableBinary(): bool
    {
        return ! is_file($this->binary) || ! is_executable($this->binary);
    }

    private function isLoggedIn(TunlerStatus $status): bool
    {
        return (bool) ($status->isLoggedIn);
    }
}
