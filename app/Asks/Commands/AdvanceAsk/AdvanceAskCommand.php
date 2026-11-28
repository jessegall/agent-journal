<?php

declare(strict_types=1);

namespace App\Asks\Commands\AdvanceAsk;

use App\Accounts\Enums\CommandEntry;
use App\Attributes\Commands\Entry;
use App\Attributes\Commands\RepeatableRead;
use App\Support\Command;

/**
 * Moves one due ask a level up its supervisor chain, or closes it unanswered; the engine runs it for each due ask, each
 * in its own transaction, so one that fails holds back no other.
 *
 * @extends Command<null>
 */
#[RepeatableRead]
#[Entry(CommandEntry::EngineMaintenance)]
final readonly class AdvanceAskCommand extends Command
{
    /**
     * The maintenance capability the engine grants for advancing asks.
     */
    public const string MAINTENANCE_SCOPE = 'supervision.advance';

    public function __construct(public string $askId) {}
}
