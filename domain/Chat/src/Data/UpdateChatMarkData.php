<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;

/**
 * A detail a chat mark learns after it was drawn, such as how many results a search returned.
 */
final class UpdateChatMarkData extends Data
{
    public function __construct(
        #[Max(60)]
        public readonly string $label,
        #[Max(400)]
        public readonly string $value,
    ) {}
}
