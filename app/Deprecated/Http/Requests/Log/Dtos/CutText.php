<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Log\Dtos;

use Spatie\LaravelData\Dto;

/**
 * A text kept up to a limit of characters, and whether it was cut to fit.
 *
 * @deprecated
 */
final class CutText extends Dto
{
    public function __construct(public readonly string $text, public readonly bool $isCut) {}

    public static function of(string $text, int $limit): self
    {
        if (self::exceedsLengthLimit($text, $limit)) {
            return new self(mb_substr($text, 0, $limit), true);
        }

        return new self($text, false);
    }

    private static function exceedsLengthLimit(string $text, int $limit): bool
    {
        return mb_strlen($text) > $limit;
    }
}
