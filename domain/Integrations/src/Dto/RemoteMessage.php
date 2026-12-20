<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * The head of one JSON-RPC message between the journal and a remote server.
 */
final class RemoteMessage extends JournalDto
{
    /**
     * @param  Option<int|string>  $id  none for a message that expects no answer
     * @param  Option<string>  $method  none for an answer
     */
    public function __construct(
        public readonly Option $id,
        public readonly Option $method,
    ) {}

    /**
     * The message the text holds; none for a text that is no JSON object.
     *
     * @param  string  $text
     * @return Option<self>
     */
    public static function read(string $text): Option
    {
        if (! str_starts_with(ltrim($text), '{') || ! json_validate($text)) {
            return new None();
        }

        return new Some(self::from(json_decode($text, true)));
    }

    /**
     * Whether it is the answer to the request with the id.
     *
     * @param  Option<int|string>  $requestId
     * @return bool
     */
    public function isResponseTo(Option $requestId): bool
    {
        return $this->method->isEmpty() && $this->id->isDefined() && $this->id->isSameAs($requestId);
    }
}
