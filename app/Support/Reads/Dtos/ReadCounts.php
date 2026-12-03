<?php

declare(strict_types=1);

namespace App\Support\Reads\Dtos;

use Spatie\LaravelData\Dto;

/**
 * What one measured operation read: the models it loaded and the queries it sent, with small breakdowns by model
 * class, connection and read or write. It keeps no SQL text, bindings or keys.
 */
final class ReadCounts extends Dto
{
    /**
     * @param  array<class-string, int>  $modelsByClass
     * @param  array<string, int>  $queriesByConnection
     * @param  array{read: int, write: int}  $queriesByCategory
     */
    public function __construct(
        public readonly int $modelsLoaded = 0,
        public readonly int $queriesRun = 0,
        public readonly int $queriesRefused = 0,
        public readonly int $queriesCompleted = 0,
        public readonly array $modelsByClass = [],
        public readonly array $queriesByConnection = [],
        public readonly array $queriesByCategory = [
            'read' => 0,
            'write' => 0,
        ],
    ) {}
}
