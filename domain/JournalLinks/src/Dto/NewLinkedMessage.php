<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Records\Attributes\ExternalId;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A message that stands in both journals from now on, and whether it was written here.
 */
final class NewLinkedMessage extends JournalDto
{
    /**
     * @param  string  $messageId
     * @param  string  $sharedId
     * @param  bool  $isLocal
     * @param  int  $revision  which version of the words over there stands here
     */
    private function __construct(
        #[Ulid]
        public readonly string $messageId,
        #[ExternalId('another journal')]
        public readonly string $sharedId,
        public readonly bool $isLocal,
        public readonly int $revision = 1,
    ) {}

    /**
     * One written here, known over there by its id here.
     */
    public static function local(string $messageId): self
    {
        return new self($messageId, $messageId, true);
    }

    /**
     * One written over there.
     */
    public static function remote(string $messageId, string $sharedId, int $revision): self
    {
        return new self($messageId, $sharedId, false, $revision);
    }
}
