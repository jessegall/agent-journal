<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonInterface;

/**
 * A message that may be sent more than once, or that was written before it is sent.
 */
final class MessageCopy extends JournalDto
{
    /**
     * @param  Option<string>  $key  the same each time the message is sent, so it is written once; none for one sent once
     * @param  int  $revision  which version of the message this is; a newer one gives it its words
     * @param  Option<CarbonInterface>  $writtenAt  when it was written, where it then stands in the inbox; none for now
     * @param  bool  $requestsAnswer  whether its writer needs an answer to it
     * @param  bool  $keepsPlace  whether it stood on the screen since it was written, so it stays above what came after it
     */
    public function __construct(
        public readonly Option $key = new None(),
        public readonly int $revision = 0,
        public readonly Option $writtenAt = new None(),
        public readonly bool $requestsAnswer = false,
        public readonly bool $keepsPlace = false,
    ) {}

    /**
     * The version of the message with the key.
     */
    public static function keyed(string $key, int $revision, bool $requestsAnswer = false): self
    {
        return new self(new Some($key), $revision, requestsAnswer: $requestsAnswer);
    }
}
