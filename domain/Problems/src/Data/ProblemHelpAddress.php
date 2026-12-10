<?php

declare(strict_types=1);

namespace Domain\Problems\Data;

use Spatie\LaravelData\Data;

/** The address of the inbox where the problem was handed over. 
 * @deprecated
 */
final class ProblemHelpAddress extends Data
{
    public function __construct(public readonly string $url) {}

    public static function at(string $url): self
    {
        return new self($url);
    }
}
