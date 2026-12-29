<?php

declare(strict_types=1);

namespace Domain\Machines\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * The new name of a machine.
 */
final class RenameMachineData extends CommandData
{
    public function __construct(
        #[Max(60), Regex('/\A[^\p{C}]+\z/u')]
        public readonly string $name,
    ) {}
}
