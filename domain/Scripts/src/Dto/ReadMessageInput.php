<?php

declare(strict_types=1);

namespace Domain\Scripts\Dto;

use App\Engine\Data\JournalDto;
use Domain\Scripts\Attributes\Help;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What a script gives to mark a message read.
 */
final class ReadMessageInput extends JournalDto
{
    public function __construct(
        #[Ulid]
        #[Help('scripts.values.read_message_input.message_id')]
        public readonly string $messageId,
    ) {}
}
