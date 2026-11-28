<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Cards\Commands\DealCards;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Support\Command;
use Tests\Fixtures\Modules\Cards\Policies\DeckPolicy;

/**
 * Deals two cards, a dealt fact after each draw, and fails after the second when asked to.
 *
 * @extends Command<string>
 */
#[Authorize(DeckPolicy::class, AccessType::Edit)]
final readonly class DealCardsCommand extends Command
{
    public function __construct(public string $deck, public bool $fails = false) {}
}
