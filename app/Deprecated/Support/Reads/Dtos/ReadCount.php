<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Reads\Dtos;

use Spatie\LaravelData\Dto;

/**
 * What one measured operation read: how many models it loaded and queries it sent. It keeps no SQL text, bindings or
 * keys.
 *
 * @deprecated
 */
final class ReadCount extends Dto
{
    public function __construct(
        public readonly int $modelsLoaded = 0,
        public readonly int $queriesRun = 0,
        public readonly int $queriesRefused = 0,
        public readonly int $queriesCompleted = 0,
    ) {}
}
