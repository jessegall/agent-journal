<?php

declare(strict_types=1);

namespace App\Deprecated\States\Dtos;

use Spatie\LaravelData\Dto;

/**
 * A context line given with a receipt key: the words as rendered and the key its state acknowledges once the reply
 * holds them.
 *
 * @deprecated
 */
final class ContextReceipt extends Dto
{
    public function __construct(
        public readonly string $words,
        public readonly string $receiptKey,
    ) {}

    /**
     * Whether the reply the driver received carries these words whole: as plain text, or as a JSON string with its
     * slashes escaped or not.
     */
    public function isHeldBy(string $reply): bool
    {
        $encoded = substr((string) json_encode($this->words, JSON_UNESCAPED_UNICODE), 1, -1);

        return array_any(
            [$this->words, $encoded, str_replace('\\/', '/', $encoded)],
            fn (string $form) => str_contains($reply, $form),
        );
    }
}
