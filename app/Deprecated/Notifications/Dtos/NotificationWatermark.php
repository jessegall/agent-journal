<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Dtos;

use App\Deprecated\Notifications\Casts\ReceiptNumberCast;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Dto;

/**
 * The newest receipt number of the list the actor saw: receipts after it stay unread.
 *
 * @deprecated
 */
final class NotificationWatermark extends Dto
{
    private const string CANONICAL_DECIMAL = '/^(0|[1-9][0-9]*)$/D';

    public function __construct(
        #[WithCast(ReceiptNumberCast::class)]
        public readonly int $through,
    ) {}

    /**
     * The receipt number a request sent, read as a canonical nonnegative decimal within PHP_INT_MAX before it is
     * converted, so no float, exponent, overflow, null or blank becomes a number.
     *
     * @throws ValidationException
     */
    public static function parseThrough(mixed $value): int
    {
        $decimal = is_int($value) ? (string) $value : $value;

        $isCanonicalNumber = is_string($decimal) && self::isWithinRange($decimal);

        if (! $isCanonicalNumber) {
            throw ValidationException::withMessages(['through' => 'Choose a valid receipt boundary.']);
        }

        return (int) $decimal;
    }

    private static function isWithinRange(string $decimal): bool
    {
        $max = (string) PHP_INT_MAX;
        $isCanonical = preg_match(self::CANONICAL_DECIMAL, $decimal) === 1;
        $isShorter = strlen($decimal) < strlen($max);
        $isEqualLength = strlen($decimal) === strlen($max);

        return $isCanonical && ($isShorter || ($isEqualLength && strcmp($decimal, $max) <= 0));
    }
}
