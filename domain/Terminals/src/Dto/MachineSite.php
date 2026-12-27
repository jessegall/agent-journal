<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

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
     * Downloads the complete script before running it with the address that worked.
     */
    public function command(string $path, string $code): string
    {
        $download = $this->download($this->origin, $path);

        foreach ($this->fallback as $address) {
            $fallback = $this->download($address, $path);
            $download = "{ {$download} || {$fallback}; }";
        }

        $line = escapeshellarg($code);
        $arguments = [$line];

        foreach ($this->pin as $pin) {
            $arguments[] = escapeshellarg($pin);
        }

        $arguments = implode(' ', $arguments);

        return '(file=$(mktemp "${TMPDIR:-/tmp}/journal-connect.XXXXXX") && trap \'rm -f "$file"\' 0 && '
            .$download.' && sh "$file" "$site" '.$arguments.')';
    }

    /**
     * Downloads with the one identity required by either address.
     */
    private function download(string $origin, string $path): string
    {
        $address = escapeshellarg($origin);
        $url = escapeshellarg($origin.$path);
        $flags = ['-q', '-fsS', '--connect-timeout', '4', '--max-time', '30'];

        foreach ($this->pin as $pin) {
            $flags = [...$flags, '--noproxy', "'*'", '--proto', "'=https'", '--insecure', '--pinnedpubkey'];

            $flags[] = escapeshellarg($pin);
        }

        $options = implode(' ', $flags);

        return '{ site='.$address.'; curl '.$options.' --output "$file" '.$url.'; }';
    }
}
