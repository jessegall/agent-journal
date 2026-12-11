<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;

/**
 * What a new message is written with: its body.
 */
final class CreateMessageData extends Data
{
    public function __construct(
        #[Max(20000)]
        public readonly string $body,
    ) {}
}
