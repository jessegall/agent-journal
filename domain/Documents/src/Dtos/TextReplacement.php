<?php

declare(strict_types=1);

namespace Domain\Documents\Dtos;

use Spatie\LaravelData\Dto;

/**
 * A draft edit that replaces one exact piece of the body, which must be there once.
 *
 * @deprecated
 */
final class TextReplacement extends Dto
{
    public function __construct(public readonly string $oldText, public readonly string $newText) {}
}
