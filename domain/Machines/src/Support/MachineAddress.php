<?php

declare(strict_types=1);

namespace Domain\Machines\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Updates\NetworkAddress;
use App\Engine\Updates\UpdateFolder;
use Domain\Machines\Contracts\MachineAddressSource;
use Domain\Machines\Dto\MachineSite;
use Domain\Machines\Http\Settings\MachinesSection;
use Illuminate\Container\Attributes\Config;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Throwable;

/**
 * The trusted installation address used for a machine's connection line.
 */
#[Scoped]
final readonly class MachineAddress
{
    /**
     * The port the host opens unless another journal on the machine has it.
     */
    private const int FIRST_PORT = 54719;

    public function __construct(
        private MachineNetwork $network,
        private Filesystem $files,
        private Journal $journal,
        private NetworkAddress $pages,
        #[Config('app.url')]
        private string $address,
        #[Config('journal.updates.folder')]
        private string $updates,
    ) {}

    /**
     * The configured HTTPS address or an HTTP address that stays on the connecting machine.
     */
    public function site(): MachineSite
    {
        $scheme = parse_url($this->address, PHP_URL_SCHEME);
        $host = parse_url($this->address, PHP_URL_HOST);
        $origin = rtrim($this->address, '/');

        if ($scheme === 'https' && is_string($host)) {
            return new MachineSite($origin);
        }

        foreach ($this->journal->extensions()->implementing(MachineAddressSource::class)->make() as $source) {
            foreach ($source->address() as $address) {
                return new MachineSite(rtrim($address, '/'));
            }
        }

        if ($this->network->isOn()) {
            return $this->networkSite();
        }

        $isLoopback = in_array($host, ['localhost', '127.0.0.1', '[::1]'], true);
        $isHttpLoopback = $scheme === 'http' && $isLoopback;

        if (! $isHttpLoopback) {
            throw new ServiceUnavailableHttpException(0, __('machines.address_required'));
        }

        return new MachineSite($origin);
    }

    /**
     * Where a connected machine opens the Machines page in a browser; none when only the journal's own machine can.
     *
     * @return Option<string>
     */
    public function settings(): Option
    {
        $isSecure = parse_url($this->address, PHP_URL_SCHEME) === 'https';
        $pages = $this->pagesAddress($isSecure);
        $path = route(MachinesSection::ROUTE, absolute: false);

        return $pages->map(static fn (string $origin): string => $origin.$path);
    }

    /**
     * The current local address and fingerprint reported by the host.
     */
    public function networkSite(): MachineSite
    {
        $path = "{$this->updates}/".UpdateFolder::REPORTS.'/machine-network-report';

        try {
            $contents = $this->files->get($path);
        } catch (FileNotFoundException $missing) {
            throw $this->starting(new Some($missing));
        }

        $report = json_decode($contents, true);
        $ip = data_get($report, 'ip');
        $port = (int) data_get($report, 'port', self::FIRST_PORT);
        $name = data_get($report, 'name');
        $pin = data_get($report, 'pin');
        $reportedAt = data_get($report, 'reportedAt');

        if (! $this->isFresh($reportedAt) || ! is_string($ip) || ! is_string($pin) || ! $this->isValid($ip, $pin)) {
            throw $this->starting();
        }

        $origin = "https://{$ip}:{$port}";

        if (! is_string($name) || ! preg_match('/\A[a-z0-9-]{1,63}\.local\z/i', $name)) {
            return new MachineSite($origin, pin: new Some($pin));
        }

        return new MachineSite("https://{$name}:{$port}", new Some($origin), new Some($pin));
    }

    /**
     * Whether the report describes a private IPv4 address and a SHA-256 public-key pin.
     */
    private function isValid(string $ip, string $pin): bool
    {
        $ranges = ['10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16'];

        return IpUtils::checkIp($ip, $ranges) && preg_match('~\Asha256//[A-Za-z0-9+/]{43}=\z~', $pin) === 1;
    }

    /**
     * Whether the host still reports that the network port is listening.
     */
    private function isFresh(mixed $reportedAt): bool
    {
        $minimum = now()->subMinute()->getTimestamp();

        return is_int($reportedAt) && $reportedAt >= $minimum;
    }

    /**
     * The network address is offered only after the host has opened the port.
     *
     * @param  Option<Throwable>  $cause
     * @return ServiceUnavailableHttpException
     */
    private function starting(Option $cause = new None()): ServiceUnavailableHttpException
    {
        $line = $this->network->isHeldByDocker() ? 'machines.network_needs_docker' : 'machines.network_starting';

        return new ServiceUnavailableHttpException(0, __($line), $cause->getOrElse(null));
    }

    /**
     * Where the pages are opened.
     *
     * @param  bool  $isSecure
     * @return Option<string>
     */
    private function pagesAddress(bool $isSecure): Option
    {
        if (! $isSecure) {
            return $this->pages->opened();
        }

        return new Some(rtrim($this->address, '/'));
    }
}
