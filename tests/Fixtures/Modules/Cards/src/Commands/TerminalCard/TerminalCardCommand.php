<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Cards\Commands\TerminalCard;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Support\Command;
use Tests\Fixtures\Modules\Cards\Policies\DeckPolicy;

/**
 * Draws a card as the terminal of a generator that yields nothing.
 *
 * @extends Command<string>
 */
#[Authorize(DeckPolicy::class, AccessType::Edit)]
final readonly class TerminalCardCommand extends Command
{
    public function __construct(public string $deck) {}
}
