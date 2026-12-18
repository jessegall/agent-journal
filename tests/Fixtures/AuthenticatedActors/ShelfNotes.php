<?php

declare(strict_types=1);

namespace Tests\Fixtures\AuthenticatedActors;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\CommandHandler;

// A handler that only runs another actor's work: the rule finds nothing here.

final readonly class WriteShelfNoteHandler extends CommandHandler
{
    public function __construct(private CurrentActor $current) {}

    public function handle(string $writerId): string
    {
        return $this->current->actingAs($writerId, static fn (): string => 'A note');
    }
}
