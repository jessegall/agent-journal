<?php

declare(strict_types=1);

namespace Domain\Plans\Resources;

use App\Engine\Data\JournalResource;

/**
 * A yes given ahead as it is sent out: its id alone.
 */
final class AheadApprovalResource extends JournalResource
{
    public function __construct(public readonly string $id) {}
}
