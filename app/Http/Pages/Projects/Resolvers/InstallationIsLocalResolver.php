<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects\Resolvers;

use App\Http\Pages\Resolver;
use Illuminate\Container\Attributes\Config;

/**
 * Whether the journal runs on the machine the browser is on: its own address is this machine, so the browser's
 * folder chooser opens the installation's folders; a journal on a server is reached by its own domain.
 *
 * @extends Resolver<bool>
 */
final class InstallationIsLocalResolver extends Resolver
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

    public function __construct(
        #[Config('app.url')]
        private readonly string $address,
    ) {}

    public function resolve(): bool
    {
        $host = parse_url($this->address, PHP_URL_HOST);

        return in_array($host, self::LOCAL_HOSTS, true);
    }
}
