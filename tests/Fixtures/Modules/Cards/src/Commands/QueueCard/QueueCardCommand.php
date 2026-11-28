<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Cards\Commands\QueueCard;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Support\Command;
use Tests\Fixtures\Modules\Cards\Policies\DeckPolicy;

/**
 * Answers its acknowledgement at once and draws a card when the attempt finishes.
 *
 * @extends Command<string>
 */
#[Authorize(DeckPolicy::class, AccessType::Edit)]
final readonly class QueueCardCommand extends Command
{
    public function __construct(public string $deck, public string $acknowledgement) {}
}
