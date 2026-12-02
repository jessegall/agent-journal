<?php

declare(strict_types=1);

namespace App\Requests\Values;

/**
 * A text kept up to a limit of characters, and whether it was cut to fit.
 */
final readonly class CutText
{
    public function __construct(public string $text, public bool $isCut) {}

    public static function of(string $text, int $limit): self
    {
        return mb_strlen($text) > $limit ? new self(mb_substr($text, 0, $limit), true) : new self($text, false);
    }
}
