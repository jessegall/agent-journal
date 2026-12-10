<?php

declare(strict_types=1);

namespace Domain\Inboxes\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * What a new message is written with: its body, the message it answers, and the files stored before it.
 */
final class CreateMessageData extends Data
{
    /**
     * @param  list<string>  $uploadIds
     */
    public function __construct(
        #[Max(20000)]
        public readonly string $body,
        #[Ulid]
        public readonly string|null $answersMessageId = null,
        public readonly array $uploadIds = [],
    ) {}
}
