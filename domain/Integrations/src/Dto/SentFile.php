<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;
use Psr\Http\Message\StreamInterface;

/**
 * A file an agent sends to GitHub, read while it is sent on.
 */
final class SentFile extends JournalDto
{
    public function __construct(
        public readonly StreamInterface $content,
        public readonly string $type,
        public readonly int $size,
    ) {}
}
