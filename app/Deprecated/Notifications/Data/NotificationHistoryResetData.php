<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The answer to a history or replay read whose cursor no longer holds: foreign, malformed or older than the kept
 * changes. The bell drops what it shows and starts again from the head.
 *
 * @deprecated
 */
#[TypeScript]
final class NotificationHistoryResetData extends Data
{
    public function __construct(public readonly bool $isReset) {}

    public static function reset(): self
    {
        return self::from(['isReset' => true]);
    }
}
