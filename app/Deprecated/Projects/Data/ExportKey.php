<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Data;

use Spatie\LaravelData\Data;

/** The key of a project folder requested for export. 
 * @deprecated
 */
final class ExportKey extends Data
{
    public function __construct(public readonly string $key) {}

    public static function of(string $key): self
    {
        return new self($key);
    }
}
