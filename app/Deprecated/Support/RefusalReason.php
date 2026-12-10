<?php

declare(strict_types=1);

namespace App\Deprecated\Support;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Bus\Contracts\Refusals\StaleRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use Illuminate\Support\Str;

/**
 * Why a browser's change was refused, as its caller reads it: a stable code and the HTTP status. A stale refusal
 * names what went stale and answers 409; another refusal is named after its class and answers its own status, or
 * 403 when it gives none.
 *
 * @deprecated
 */
final readonly class RefusalReason
{
    private function __construct(public string $code, public int $status) {}

    public static function of(CommandRefusal $refusal): self
    {
        if (self::isStaleRefusal($refusal)) {
            return new self($refusal->staleCode(), 409);
        }

        $code = Str::kebab(class_basename($refusal));

        if (self::isCodedRefusal($refusal)) {
            return new self($code, $refusal->refusalCode()->status());
        }

        return new self($code, 403);
    }

    /** @phpstan-assert-if-true StaleRefusal $refusal */
    private static function isStaleRefusal(CommandRefusal $refusal): bool
    {
        return $refusal instanceof StaleRefusal;
    }

    /** @phpstan-assert-if-true CodedRefusal $refusal */
    private static function isCodedRefusal(CommandRefusal $refusal): bool
    {
        return $refusal instanceof CodedRefusal;
    }
}
