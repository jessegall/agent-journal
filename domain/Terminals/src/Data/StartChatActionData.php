<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\JournalData;

/**
 * The answer to Start on the start screen: the journal command starts a chat with the program, the account, the model
 * and the effort chosen there.
 */
final class StartChatActionData extends JournalData
{
    /**
     * @param  string  $action
     * @param  array<string, string>  $values
     */
    public function __construct(
        public readonly string $action,
        public readonly array $values,
    ) {}
}
