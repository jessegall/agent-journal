<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Cards\Commands\YieldCard;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Support\Command;
use Tests\Fixtures\Modules\Cards\Policies\DeckPolicy;

/**
 * Draws a card by yielding the draw and returning its reply.
 *
 * @extends Command<string>
 */
#[Authorize(DeckPolicy::class, AccessType::Edit)]
final readonly class YieldCardCommand extends Command
{
    public function __construct(public string $deck) {}
}
