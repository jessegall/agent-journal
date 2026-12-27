<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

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
     * The line that fetches the script of the code and runs it. On the home network it takes the address by number, which
     * every machine there finds, and only from the journal with this certificate.
     */
    public function command(#[SensitiveParameter] string $code): string
    {
        $origin = $this->fallback->getOrElse($this->origin);
        $path = route('installer.show', $code, absolute: false);
        $address = escapeshellarg($origin.$path);

        foreach ($this->pin as $pin) {
            $certificate = escapeshellarg($pin);

            return "curl -fsSk --pinnedpubkey {$certificate} {$address} | sh";
        }

        return "curl -fsSL {$address} | sh";
    }
}
