<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\MapInputName;

/**
 * One line of the log ngrok writes, with only what shows how its tunnel is.
 */
final class NgrokLogEntry extends JournalDto
{
    /**
     * @param  Option<mixed>  $message
     * @param  Option<mixed>  $url  where the tunnel is reached, once it opened
     */
    public function __construct(
        #[MapInputName('msg')]
        public readonly Option $message,
        public readonly Option $url,
    ) {}

    /**
     * Whether its message is one of the pattern.
     */
    public function hasMessage(string $pattern): bool
    {
        return $this->message
            ->filter(static fn (mixed $message): bool => is_string($message) && preg_match($pattern, $message) === 1)
            ->isDefined();
    }
}
