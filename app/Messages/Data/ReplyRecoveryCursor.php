<?php

declare(strict_types=1);

namespace App\Messages\Data;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * Where reply recovery stands: the last reply's inbox, number and message, made from that message's resource.
 *
 * @deprecated
 */
final class ReplyRecoveryCursor extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $inboxId,
        public readonly int $number,
        #[MapInputName('id'), Ulid]
        public readonly string $messageId,
    ) {}
}
