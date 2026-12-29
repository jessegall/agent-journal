<?php

declare(strict_types=1);

namespace Domain\Machines\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Machines\Enums\MachineProgramState;
use Illuminate\Support\Carbon;

/**
 * The version and verification result of a machine release.
 */
#[Generated('resource-shapes')]
final class MachineProgramResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $version
     * @param  Option<string>  $listDigest
     * @param  array<array-key, mixed>  $digests
     * @param  MachineProgramState  $state
     * @param  Option<string>  $reason
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     */
    public function __construct(
        public readonly string $id,
        public readonly string $version,
        public readonly Option $listDigest,
        public readonly array $digests,
        public readonly MachineProgramState $state,
        public readonly Option $reason,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}
