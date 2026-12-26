<?php

declare(strict_types=1);

namespace App\Engine\States\Listeners;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Settings\Settings;
use App\Engine\States\Commands\MarkToolCardsStale\MarkToolCardsStaleCommand;
use App\Engine\States\StateTypeRegistry;
use App\Engine\States\ToolCardReader;

/**
 * Marks the cards of all actors as stale after an event a state named for it.
 */
final readonly class StaleCardMarker
{
    public function __construct(
        private StateTypeRegistry $types,
        private Settings $settings,
        private CommandBus $commands,
    ) {}

    /**
     * Marks them when the event is one of those, while the journal prepares answers.
     */
    public function handle(BusMessage $event): void
    {
        if ($this->types->makesCardsStale($event::class) && $this->settings->switchOf(ToolCardReader::SETTING)) {
            $this->commands->dispatch(new MarkToolCardsStaleCommand());
        }
    }
}
