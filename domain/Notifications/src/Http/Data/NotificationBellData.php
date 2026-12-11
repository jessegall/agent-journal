<?php

declare(strict_types=1);

namespace Domain\Notifications\Http\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The texts and address of the notification bell in the top bar.
 */
#[TypeScript]
final class NotificationBellData extends Data
{
    public function __construct(
        public readonly string $label,
        public readonly string $unreadLabel,
        public readonly string $href,
        public readonly string $seeAllLabel,
        public readonly string $emptyLabel,
    ) {}
}
