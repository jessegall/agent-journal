<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * That everything an integration does was allowed for the work an agent does now.
 */
final class WorkAllowance extends JournalDto
{
    /**
     * @param  string  $accountId
     * @param  int  $version  the version of the service it was allowed for
     * @param  string  $allowedBy  the actor who allowed it
     */
    public function __construct(
        #[Ulid]
        public readonly string $accountId,
        public readonly int $version,
        public readonly string $allowedBy,
    ) {}
}
