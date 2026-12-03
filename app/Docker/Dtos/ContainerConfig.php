<?php

declare(strict_types=1);

namespace App\Docker\Dtos;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Dto;

/**
 * What a container was created with, as Docker reports it: its labels.
 */
final class ContainerConfig extends Dto
{
    /**
     * @param  array<string, string>  $labels
     */
    public function __construct(
        #[MapInputName('Labels')]
        public readonly array $labels = [],
    ) {}
}
