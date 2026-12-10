<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use Spatie\LaravelData\Data;

/** The saved version of a task dependency graph. 
 * @deprecated
 */
final class GraphVersion extends Data
{
    public function __construct(public readonly string $version) {}

    public static function of(string $version): self
    {
        return new self($version);
    }
}
