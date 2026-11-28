<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Cards\Commands\ReturnCard;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Support\Command;
use Tests\Fixtures\Modules\Cards\Policies\DeckPolicy;

/**
 * Draws a card by returning the draw as its answer.
 *
 * @extends Command<string>
 */
#[Authorize(DeckPolicy::class, AccessType::Edit)]
final readonly class ReturnCardCommand extends Command
{
    public function __construct(public string $deck) {}
}
