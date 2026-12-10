<?php

declare(strict_types=1);

namespace App\Deprecated\Installation;

use App\Deprecated\Http\Contracts\InstalledVersion;
use App\Deprecated\Installation\Contracts\AppContext as AppContextContract;
use App\Deprecated\Installation\Exceptions\InstallationAddressInvalid;
use Illuminate\Container\Attributes\Config;

/**
 * The installation as the journal's config and checkout describe it.
 *
 * @deprecated
 */
final readonly class AppContext implements AppContextContract
{
    /**
     * The hosts that name this machine itself.
     */
    private const array LOCAL_HOSTS = [
        'localhost',
        '127.0.0.1',
        '[::1]',
        '::1',
    ];

    private const string DEVELOPMENT_ENVIRONMENT = 'local';

    public function __construct(
        #[Config('app.url')]
        private string $address,
        #[Config('app.env')]
        private string $environment,
        private InstalledVersion $installed,
    ) {}

    public function isHosted(): bool
    {
        return ! in_array($this->host(), self::LOCAL_HOSTS, true);
    }

    /**
     * @throws InstallationAddressInvalid when app.url names no host
     */
    public function host(): string
    {
        $host = parse_url($this->address, PHP_URL_HOST);

        if ($this->hasNoHost($host)) {
            throw InstallationAddressInvalid::withoutHost($this->address);
        }

        return strtolower($host);
    }

    public function version(): string
    {
        return $this->installed->label();
    }

    public function isDevelopment(): bool
    {
        return $this->environment === self::DEVELOPMENT_ENVIRONMENT;
    }

    /** @phpstan-assert-if-false =string $host */
    private function hasNoHost(string|false|null $host = null): bool
    {
        return ! is_string($host) || $host === '';
    }
}
