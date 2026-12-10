<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dtos;

use App\Data\Attributes\Rules\ExternalId;
use Spatie\LaravelData\Dto;

/**
 * A container Docker runs, by the id Docker gave it and the name it runs under.
 *
 * @deprecated
 */
final class Container extends Dto
{
    public function __construct(
        #[ExternalId('Docker')]
        public readonly string $id,
        public readonly string $name,
    ) {}
}
