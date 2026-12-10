<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Support\Gateways;

/**
 * Whether an address a gateway reports is exactly its configured public origin: HTTPS, the same host, and no port,
 * path, query or credentials of its own. Any other address fails closed.
 *
 * @deprecated
 */
final readonly class PublicOriginValidator
{
    public function accepts(string $address, string $publicOrigin): bool
    {
        $host = parse_url($publicOrigin, PHP_URL_HOST);

        if (! $this->isHostText($host)) {
            return false;
        }

        $origin = "https://{$host}";

        return in_array(
            $publicOrigin,
            [$origin, "{$origin}/"],
            true,
        ) && in_array($address, [$origin, "{$origin}/"], true);
    }

    /**
     * @phpstan-assert-if-true string $host
     */
    private function isHostText(mixed $host): bool
    {
        return is_string($host);
    }
}
