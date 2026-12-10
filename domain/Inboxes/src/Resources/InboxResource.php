<?php

declare(strict_types=1);

namespace Domain\Inboxes\Resources;

use Spatie\LaravelData\Data;

/**
 * An inbox as it is sent out.
 */
final class InboxResource extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $label,
    ) {}
}
