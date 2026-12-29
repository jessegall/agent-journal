<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Container\Attributes\Config;
use Illuminate\Container\Attributes\Scoped;

/**
 * The address of the journal itself, and whether other journals reach it there: https, on a name of the public
 * internet. The journal that joins checks for itself where the name leads.
 */
#[Scoped]
final readonly class PublicAddress
{
    /**
     * A plain name with a dot in it that ends in letters, so an IP address is none.
     */
    private const string HOST_NAME = '/^([a-z0-9-]+\.)+([a-z][a-z0-9-]+)$/iD';

    /**
     * The endings only a machine or a network of one's own answers to.
     */
    private const array INNER_ENDINGS = ['localhost', 'local', 'internal', 'lan', 'home', 'arpa', 'test', 'invalid'];

    private const int HTTPS_PORT = 443;

    public function __construct(
        #[Config('app.url')]
        private string $address,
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
        return self::hostOf($this->address);
    }

    /**
     * The name of an address that is https on a name of the public internet, without a path or anything else; none for
     * any other, such as one with a number or a local name.
     *
     * @param  string  $address
     * @return Option<string>
     */
    public static function hostOf(string $address): Option
    {
        $components = parse_url($address) ?: [];
        $path = Option::fromArraysValue($components, 'path')->getOrElse('/');
        $port = Option::fromArraysValue($components, 'port')->getOrElse(self::HTTPS_PORT);
        $scheme = Option::fromArraysValue($components, 'scheme');
        $extras = array_intersect_key($components, array_flip(['user', 'pass', 'query', 'fragment']));

        $isPublic = $scheme->isSameAs(new Some('https'))
            && $port === self::HTTPS_PORT
            && $path === '/'
            && $extras === [];

        return Option::fromArraysValue($components, 'host')
            ->map(strval(...))
            ->filter(static fn (): bool => $isPublic)
            ->filter(self::isPublicName(...));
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
