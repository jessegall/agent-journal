<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Engine\Data\JournalDto;
use Domain\Terminals\Commands\ReconnectTerminalChat\ReconnectTerminalChatCommand;
use Domain\Terminals\Commands\RegisterTerminalSession\RegisterTerminalSessionCommand;

/**
 * What recognises a terminal that sends the same request again, as after an answer that got lost.
 */
final class TerminalRegistration extends JournalDto
{
    /**
     * @param  string  $digest  the digest of all the terminal sent, the token of its driver included
     */
    public function __construct(public readonly string $digest) {}

    /**
     * The registration of a terminal that starts a chat.
     */
    public static function ofStart(RegisterTerminalSessionCommand $command): self
    {
        return self::ofValues([
            'start',
            $command->authenticatedActorId,
            $command->projectId,
            $command->provider->key(),
            $command->data->toArray(),
            $command->chat->toArray(),
            [...$command->accountId],
            [...$command->executionHost],
            $command->tokenHash,
        ]);
    }

    /**
     * The registration of a terminal that takes up a chat again.
     */
    public static function ofReturn(ReconnectTerminalChatCommand $command): self
    {
        return self::ofValues([
            'return',
            $command->terminalChatId,
            $command->projectId,
            $command->proof->toArray(),
            $command->tokenHash,
        ]);
    }

    /**
     * @param  list<mixed>  $values
     * @return self
     */
    private static function ofValues(array $values): self
    {
        $text = json_encode($values, JSON_THROW_ON_ERROR);

        return new self(hash('sha256', $text));
    }
}
