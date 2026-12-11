<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;

/**
 * What an inbox is changed to.
 */
final class UpdateInboxData extends Data
{
    public function __construct(
        #[Max(120)]
        public readonly string $label,
    ) {}
}
