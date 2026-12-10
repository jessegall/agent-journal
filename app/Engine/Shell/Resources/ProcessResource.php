<?php

declare(strict_types=1);

namespace App\Engine\Shell\Resources;

use App\Engine\Shell\Enums\ProcessState;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * A process as it is sent out: its output left out until it finished.
 */
final class ProcessResource extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $command,
        public readonly string|Optional $output,
        public readonly ProcessState $state,
    ) {}
}
