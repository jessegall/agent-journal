<?php

declare(strict_types=1);

namespace App\Engine\Http;

use App\Engine\Http\Exceptions\InstallationAddressRefused;
use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Config;
use Override;

/**
 * The address users reach the journal at, as its owner set it, for a link that leaves the journal, such as a
 * sign-in handoff opened on another machine.
 */
final readonly class InstallationAddress implements Contracts\InstallationAddress
{
    public function __construct(
        #[Config('app.url')]
        private string $origin,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function route(string $name, array $parameters = []): string
    {
        $origin = $this->checkedOrigin();
        $path = route($name, $parameters, absolute: false);

        return rtrim($origin, '/').$path;
    }

    /**
     * The address, refused unless it is only a scheme, a host and a port: HTTPS, or HTTP on a loopback address.
     */
    private function checkedOrigin(): string
    {
        $parsedUrl = parse_url($this->origin);

        if (! $this->isOriginOnly($parsedUrl) || ! $this->isSafeScheme($parsedUrl['scheme'], $parsedUrl['host'])) {
            throw InstallationAddressRefused::notAnOrigin($this->origin);
        }

        return $this->origin;
    }

    /**
     * Whether the parsed address has a scheme and a host and nothing else.
     *
     * @param  array<string, int|string>|false  $parsedUrl
     *
     * @phpstan-assert-if-true array{scheme: string, host: string} $parsedUrl
     *
     * @return bool
     */
    private function isOriginOnly(array|false $parsedUrl): bool
    {
        return is_array($parsedUrl) && isset($parsedUrl['scheme'], $parsedUrl['host']) && $this->hasNothingElse($parsedUrl);
    }

    /**
     * Whether the address holds no user, password, path, query or fragment.
     *
     * @param  array<string, int|string>  $parsedUrl
     * @return bool
     */
    private function hasNothingElse(array $parsedUrl): bool
    {
        $extraPath = Option::fromArraysValue($parsedUrl, 'path')->filter(static fn (mixed $path): bool => $path !== '/');
        $hasNoExtras = ! isset($parsedUrl['user']) && ! isset($parsedUrl['pass']) && ! isset($parsedUrl['query']) && ! isset($parsedUrl['fragment']);

        return $hasNoExtras && $extraPath->isEmpty();
    }

    /**
     * Whether the scheme is HTTPS, or HTTP on this machine's own address.
     */
    private function isSafeScheme(string $scheme, string $host): bool
    {
        $isLoopback = in_array($host, ['127.0.0.1', 'localhost', '[::1]'], true);

        return $scheme === 'https' || ($scheme === 'http' && $isLoopback);
    }
}
