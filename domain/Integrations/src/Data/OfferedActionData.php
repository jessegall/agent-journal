<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;

/**
 * An action as an agent finds it, without anything of its request.
 */
final class OfferedActionData extends JournalData
{
    public function __construct(
        public readonly string $action,
        public readonly string $service,
        public readonly string $label,
        public readonly string $description,
        public readonly bool $needsApproval,
    ) {}
}
