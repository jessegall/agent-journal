<?php

declare(strict_types=1);

namespace App\Engine\Texts;

/**
 * The shape of a text that is one line, without control characters.
 */
final readonly class OneLine
{
    public const string PATTERN = '/\A[^\p{Cc}\p{Zl}\p{Zp}]*\z/u';
}
