<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The service a proposal changes, in the version the agent read.
 */
final class ProposedChange extends JournalDto
{
    public function __construct(
        #[Ulid]
        public readonly string $serviceId,
        public readonly int $baseVersion,
    ) {}
}
