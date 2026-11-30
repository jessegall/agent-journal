<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Exceptions\DestinationRefused;
use App\Connections\Integrations\Values\Recipient;
use App\Connections\Integrations\Values\TrustedInstance;
use GuzzleHttp\TransferStats;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * Sends an integration request only where its approved recipient leads, pinned there: the recipient's name is
 * resolved in both address families and every address checked, the connection is pinned to a checked address under
 * the recipient's TLS name, nothing is redirected or proxied, and a request that connected anywhere else fails.
 */
final readonly class IntegrationTransport
{
    // Never reached by an integration: loopback, unspecified, link-local, cloud metadata, multicast, broadcast and
    // IPv4 inside IPv6 forms, in both families.
    private const array ALWAYS_REFUSED = [
        '0.0.0.0/8',
        '127.0.0.0/8',
        '169.254.0.0/16',
        '100.100.100.200/32',
        '224.0.0.0/4',
        '240.0.0.0/4',
        '::/128',
        '::1/128',
        'fe80::/10',
        'fd00:ec2::254/128',
        'ff00::/8',
        '::ffff:0:0/96',
        '64:ff9b::/96',
        '2002::/16',
    ];

    // Reached only through an operator's trusted instance: private, shared and benchmark networks.
    private const array PRIVATE = [
        '10.0.0.0/8',
        '172.16.0.0/12',
        '192.168.0.0/16',
        '100.64.0.0/10',
        '198.18.0.0/15',
        'fc00::/7',
    ];

    /**
     * @param  list<array{host: string, port: int, prefix: string, network: string}>  $trustedInstances
     */
    public function __construct(
        private Factory $http,
        #[Config('journal.integrations.trusted_instances')]
        private array $trustedInstances,
        #[Config('app.url')]
        private string $journalAddress,
    ) {}

    /**
     * A request to the recipient, pinned to one checked address of its host.
     */
    public function pinned(Recipient $recipient): PendingRequest
    {
        $address = $this->checkedAddress($recipient);

        return $this->http
            ->withOptions([
                'proxy' => '',
                'verify' => true,
                'curl' => [CURLOPT_RESOLVE => ["{$recipient->host}:{$recipient->port}:{$this->literal($address)}"]],
                'on_stats' => function (TransferStats $stats) use ($recipient, $address): void {
                    $connected = $stats->getHandlerStat('primary_ip');

                    if (is_string($connected) && $connected !== '' && inet_pton($connected) !== inet_pton($address)) {
                        throw DestinationRefused::connectedElsewhere($recipient->host);
                    }
                },
            ])
            ->withoutRedirecting();
    }

    /**
     * The address the recipient's request is pinned to, after every address its host has was checked.
     */
    public function checkedAddress(Recipient $recipient): string
    {
        if ($recipient->host === strtolower((string) parse_url($this->journalAddress, PHP_URL_HOST))) {
            throw DestinationRefused::journalItself($recipient->host);
        }

        $addresses = $this->addressesOf($recipient->host);

        if ($addresses === []) {
            throw DestinationRefused::unresolved($recipient->host);
        }

        foreach ($addresses as $address) {
            $this->check($recipient, $address);
        }

        return $addresses[0];
    }

    private function check(Recipient $recipient, string $address): void
    {
        if (IpUtils::checkIp($address, self::ALWAYS_REFUSED)) {
            throw DestinationRefused::alwaysRefused($recipient->host);
        }

        if (! IpUtils::checkIp($address, self::PRIVATE)) {
            return;
        }

        foreach ($this->trustedInstances as $entry) {
            if (TrustedInstance::fromSetting($entry)->admits($recipient, $address)) {
                return;
            }
        }

        throw DestinationRefused::untrustedPrivate($recipient->host);
    }

    /**
     * Every address of the host in both families; a host written as an address is that address alone.
     *
     * @return list<string>
     */
    private function addressesOf(string $host): array
    {
        $literal = trim($host, '[]');

        if (filter_var($literal, FILTER_VALIDATE_IP) !== false) {
            return [$literal];
        }

        $records = dns_get_record($host, DNS_A | DNS_AAAA);

        return array_map(fn (array $record) => $record['ip'] ?? $record['ipv6'], $records ?: []);
    }

    private function literal(string $address): string
    {
        if (str_contains($address, ':')) {
            return "[{$address}]";
        }

        return $address;
    }
}
