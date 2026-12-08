<?php

declare(strict_types=1);

namespace App\Projects\Dtos\Support;

/**
 * The project export a caller asks about, by its id.
 */
final readonly class ExportSelection
{
    public function __construct(public string $export) {}
}
