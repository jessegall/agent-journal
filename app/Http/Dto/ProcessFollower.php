<?php

declare(strict_types=1);

namespace App\Http\Dto;

use App\Engine\Data\JournalDto;

/**
 * A user with a running process on an open page.
 */
final class ProcessFollower extends JournalDto
{
    private const string SEPARATOR = '|';

    private const string OPEN = 'open';

    private const string CLOSED = 'closed';

    /**
     * @param  string  $userId
     * @param  string  $processId
     * @param  bool  $isOpen  whether the page shows what the process prints
     */
    public function __construct(
        public readonly string $userId,
        public readonly string $processId,
        public readonly bool $isOpen,
    ) {}

    /**
     * The follower a text names.
     */
    public static function fromText(string $text): self
    {
        [$userId, $processId, $state] = explode(self::SEPARATOR, $text);

        return new self($userId, $processId, $state === self::OPEN);
    }

    /**
     * The follower as one text.
     */
    public function toText(): string
    {
        $state = $this->isOpen ? self::OPEN : self::CLOSED;

        return implode(self::SEPARATOR, [$this->userId, $this->processId, $state]);
    }
}
