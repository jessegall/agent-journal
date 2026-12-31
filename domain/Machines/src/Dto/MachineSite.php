<?php

declare(strict_types=1);

namespace Domain\Machines\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use SensitiveParameter;

/**
 * One installation address, with the number and public-key fingerprint of a local network port when available.
 */
final class MachineSite extends JournalDto
{
    /**
     * @param  string  $origin
     * @param  Option<string>  $fallback
     * @param  Option<string>  $pin
     */
    public function __construct(
        public readonly string $origin,
        public readonly Option $fallback = new None(),
        public readonly Option $pin = new None(),
    ) {}

    /**
     * Every address of the journal a machine may try, the one it had best keep first.
     *
     * @return list<string>
     */
    public function addresses(): array
    {
        return [$this->origin, ...$this->fallback];
    }

    /**
     * The command that fetches the script of the code at the address of the journal that has the pin, and runs it.
     */
    public function command(#[SensitiveParameter] string $code): string
    {
        $origin = $this->fallback->getOrElse($this->origin);

        return self::fetching($origin.route('installer.show', $code, absolute: false), $this->pin);
    }

    /**
     * The command that fetches the script at the address and runs it. With a pin it takes the script of nothing but
     * the holder of that key, past any proxy, as the certificate is one the machine does not know.
     *
     * @param  string  $address
     * @param  Option<string>  $pin
     * @return string
     */
    public static function fetching(#[SensitiveParameter] string $address, Option $pin = new None()): string
    {
        foreach ($pin as $key) {
            return "curl -q -fsSk --noproxy '*' --pinnedpubkey ".escapeshellarg($key)." {$address} | sh";
        }

        return "curl -q -fsS {$address} | sh";
    }
}
