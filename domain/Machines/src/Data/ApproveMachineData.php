<?php

declare(strict_types=1);

namespace Domain\Machines\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * The key whose four words the owner compared and approved.
 */
final class ApproveMachineData extends CommandData
{
    public function __construct(
        #[Regex('/\A[a-f0-9]{64}\z/')]
        public readonly string $key,
    ) {}
}
