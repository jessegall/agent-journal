<?php

declare(strict_types=1);

namespace App\Http\Screens\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * How one page of a try went.
 */
final class TriedPage extends JournalDto
{
    /**
     * @param  string  $address
     * @param  bool  $isTried  false for one that could not be judged
     * @param  Option<string>  $fault  why it failed
     */
    private function __construct(
        public readonly string $address,
        public readonly bool $isTried,
        public readonly Option $fault = new None(),
    ) {}

    public static function opened(string $address): self
    {
        return new self($address, true);
    }

    public static function notTried(string $address): self
    {
        return new self($address, false);
    }

    public static function failed(string $address, string $why): self
    {
        return new self($address, true, new Some($why));
    }
}
