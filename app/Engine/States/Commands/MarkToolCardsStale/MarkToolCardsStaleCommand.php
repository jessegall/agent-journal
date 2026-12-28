<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\MarkToolCardsStale;

use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Command;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Has every card answer nothing until it is written again, as something changed that a state reads elsewhere.
 *
 * @extends Command<void>
 */
#[ChangesOwnRows]
final readonly class MarkToolCardsStaleCommand extends Command
{
    /**
     * @param  Option<string>  $actorId  none for the cards of all actors
     */
    public function __construct(public Option $actorId = new None()) {}
}
