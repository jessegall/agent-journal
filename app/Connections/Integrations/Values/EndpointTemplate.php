<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Values;

use App\Connections\Exceptions\InstanceAddressRefused;

/**
 * An endpoint as a module declares it: one of the module's addresses and a path after it, whose {placeholders} take
 * typed values, each encoded on its own. It only ever appends to the address, so it never leaves the installation.
 */
final readonly class EndpointTemplate
{
    public function __construct(public string $address, public string $path) {}

    public static function parse(string $template): self
    {
        if (preg_match('~^\{([a-z]+)\}(.*)$~', $template, $parts) !== 1) {
            throw InstanceAddressRefused::malformed('an endpoint that does not start at an address');
        }

        return new self($parts[1], $parts[2]);
    }

    /**
     * @param  array<string, string|int>  $values  the placeholders' values, such as the client id in a revoke path
     */
    public function on(InstanceAddresses $addresses, array $values = []): string
    {
        return self::filled($addresses->root($this->address).$this->path, $values);
    }

    /**
     * Fills each {placeholder} of an address with its value, encoded on its own so it stays one path segment.
     *
     * @param  array<string, string|int>  $values
     */
    public static function filled(string $address, array $values): string
    {
        return (string) preg_replace_callback('~\{([a-z_]+)\}~', function (array $placeholder) use ($values): string {
            $value = $values[$placeholder[1]] ?? throw InstanceAddressRefused::missingParameter($placeholder[1]);

            return rawurlencode((string) $value);
        }, $address);
    }

    public function template(): string
    {
        return "{{$this->address}}{$this->path}";
    }
}
