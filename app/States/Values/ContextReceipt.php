<?php

declare(strict_types=1);

namespace App\States\Values;

use Illuminate\Support\Arr;

/**
 * A context line given with a receipt key: the words as rendered and the key its state acknowledges once the reply
 * holds them.
 */
final readonly class ContextReceipt
{
    public function __construct(
        public string $words,
        public string $receiptKey,
    ) {}

    /**
     * Whether the reply the driver received carries these words whole in one of its texts.
     */
    public function isHeldBy(string $reply): bool
    {
        $decoded = json_decode($reply, true);
        $texts = is_array($decoded) ? Arr::flatten($decoded) : [$reply];

        return array_any($texts, fn (mixed $text) => is_string($text) && str_contains($text, $this->words));
    }
}
