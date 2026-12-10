<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Dtos;

use App\Deprecated\Access\Contracts\Events\FactOrigin;
use Spatie\LaravelData\Dto;

/**
 * A fact the shell syntax gives by itself, such as a > redirect writing its target.
 *
 * @deprecated
 */
final class SyntaxOrigin extends Dto implements FactOrigin
{
    public function __construct(public readonly string $construct) {}

    public function reference(): string
    {
        return "syntax:{$this->construct}";
    }
}
