<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Data;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Notifications\Data\NotificationDestination;

/**
 * One receipt as its recipient sees it: its place in the sequence, when it was read, its plain-text title and where
 * it leads. A target that is gone but may still be named has no destination and a generic title.
 *
 * @deprecated
 */
#[TypeScript]
final class NotificationItem extends Data
{
    public const string UNAVAILABLE_TITLE = 'This item is unavailable';

    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $sequence,
        public readonly CarbonImmutable|null $readAt,
        public readonly string $title,
        public readonly NotificationDestination|Optional $target,
    ) {}
}
