<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\MarkToolCardsStale;

use App\Engine\Bus\Command;

/**
 * Has every card answer nothing until it is written again, as something changed that a state reads elsewhere.
 *
 * @extends Command<void>
 */
final readonly class MarkToolCardsStaleCommand extends Command {}
