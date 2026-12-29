<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ShowRecordCards;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Chat\Commands\ChatCommand;

/**
 * Sends the card of a record that changed to the open pages of every chat that shows it.
 *
 * @extends ChatCommand<void>
 */
#[InternalCommand]
final readonly class ShowRecordCardsCommand extends ChatCommand
{
    /**
     * @param  string  $record  the record reference as text
     */
    public function __construct(public string $record) {}
}
