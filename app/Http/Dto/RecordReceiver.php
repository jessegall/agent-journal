<?php

declare(strict_types=1);

namespace App\Http\Dto;

use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * An agent a user can give a record to or share one with, and the chat it works in.
 */
final readonly class RecordReceiver
{
    /**
     * @param  string  $actorId
     * @param  string  $name
     * @param  DriverMarkData  $mark
     * @param  Option<string>  $chat  none for an agent without a chat
     */
    public function __construct(
        public string $actorId,
        public string $name,
        public DriverMarkData $mark,
        public Option $chat = new None(),
    ) {}

    /**
     * The agent with the chat it works in.
     */
    public function inChat(string $chat): self
    {
        return clone ($this, ['chat' => Option::ensure($chat)]);
    }
}
