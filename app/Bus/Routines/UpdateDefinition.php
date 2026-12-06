<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use Spatie\LaravelData\Data;

final readonly class UpdateDefinition
{
    /**
     * @param  class-string<Data>  $input
     * @param  list<string>  $output
     */
    public function __construct(
        public RoutineType $type,
        public string $input,
        public array $output,
    ) {}
}
