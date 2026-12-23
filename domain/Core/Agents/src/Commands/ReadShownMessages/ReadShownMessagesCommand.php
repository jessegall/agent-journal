<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\ReadShownMessages;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;

/**
 * Records the acting agent as a reader of the messages its states just showed it, once those states are saved.
 *
 * @extends Command<null>
 */
#[Atomic]
#[InternalCommand]
final readonly class ReadShownMessagesCommand extends Command
{
    /**
     * @param  list<string>  $inboxIds
     * @param  array<string, int>  $versions  the version of each message that was shown, by its id
     */
    public function __construct(public array $inboxIds, public array $versions) {}
}
