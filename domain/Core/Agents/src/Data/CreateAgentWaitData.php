<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;

/**
 * What an agent says it waits for: one command it started, as it wrote it, and a short title for the chat.
 */
final class CreateAgentWaitData extends Data
{
    public function __construct(
        #[Min(1), Max(4000)]
        public readonly string $command,
        #[Min(1), Max(120)]
        public readonly string $title,
    ) {}
}
