<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Options\Option;
use Domain\JournalLinks\Exceptions\JournalLinkRefused;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Routing\UrlGenerator;

/**
 * The address other journals reach this one at: https, on a name of the public internet. The journal that joins checks
 * for itself where the name leads.
 */
final readonly class PublicAddress
{
    /**
     * A plain name with a dot in it that ends in letters, so an IP address is none.
     */
    private const string HOST_NAME = '/^([a-z0-9-]+\.)+([a-z][a-z0-9-]+)$/iD';

    /**
     * The endings only a computer or a network of one's own answers to.
     */
    private const array INNER_ENDINGS = [
        'localhost',
        'local',
        'internal',
        'lan',
        'home',
        'arpa',
        'test',
        'invalid',
    ];

    private const int HTTPS_PORT = 443;

    public function __construct(
        #[Config('app.url')]
        private string $address,
        private UrlGenerator $urls,
    ) {}

    /**
     * The address as it is set, also when no other journal can reach it.
     */
    public function written(): string
    {
        return $this->address;
    }

    /**
     * Whether another journal can reach this one.
     */
    public function isPublic(): bool
    {
        return $this->host()->isDefined();
    }

    /**
     * The name another journal finds this one under; none while it cannot be reached.
     *
     * @return Option<string>
     */
    public function host(): Option
    {
        $parts = parse_url($this->address) ?: [];
        $path = Option::fromArraysValue($parts, 'path')->getOrElse('/');
        $port = Option::fromArraysValue($parts, 'port')->getOrElse(self::HTTPS_PORT);
        $scheme = Option::fromArraysValue($parts, 'scheme')->getOrElse('');
        $host = strval(Option::fromArraysValue($parts, 'host')->getOrElse(''));
        $extras = array_intersect_key($parts, array_flip(['user', 'pass', 'query', 'fragment']));

        $isPublic = $scheme === 'https'
            && $port === self::HTTPS_PORT
            && $path === '/'
            && $extras === []
            && self::isPublicName($host);

        return Option::when($isPublic, $host);
    }

    /**
     * The whole address of a route, for another journal; refused while this one cannot be reached.
     *
     * @param  string  $route
     * @param  array<string, string>  $parameters
     * @return string
     */
    public function linkTo(string $route, array $parameters): string
    {
        $this->assertPublic();

        return rtrim($this->address, '/').$this->urls->route($route, $parameters, absolute: false);
    }

    /**
     * Refuses while no other journal can reach this one.
     */
    private function assertPublic(): void
    {
        if (! $this->isPublic()) {
            throw JournalLinkRefused::noPublicAddress();
        }
    }

    /**
     * Whether the name is one of the public internet.
     */
    private static function isPublicName(string $host): bool
    {
        return preg_match(self::HOST_NAME, $host, $found) === 1
            && ! in_array(strtolower($found[2]), self::INNER_ENDINGS, true);
    }
}
