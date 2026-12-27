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
     * @param  Option<string>  $page  where the pages of the journal open on the home network
     */
    public function __construct(
        public readonly string $origin,
        public readonly Option $fallback = new None(),
        public readonly Option $pin = new None(),
        public readonly Option $page = new None(),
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
     * The line that fetches the script of the code and runs it. On the home network the machine does not know the
     * certificate of the journal yet, so the script it fetches brings what to expect.
     */
    public function command(#[SensitiveParameter] string $code): string
    {
        $origin = $this->page->getOrElse($this->fallback->getOrElse($this->origin));
        $address = $origin.route('installer.show', $code, absolute: false);
        $options = $this->pin->isEmpty() ? '-fsSL' : '-sk';

        return "curl {$options} {$address} | sh";
    }
}
