<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\StateSections;

use App\Engine\Drivers\Enums\HookType;
use App\Engine\Drivers\HookCall;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use Domain\Core\Actors\Models\Actor;

/**
 * A shelf's state, its methods out of their sections.
 */
#[State(Actor::class, 'shelves.shelf')]
final class ShelfState extends ActorState
{
    // ----------[ Hooks ]----------

    /**
     * Lets every tool through.
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): iterable
    {
        return $this->allowed();
    }

    /**
     * Lets the stop through.
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): iterable
    {
        return $this->allowed();
    }

    // ----------[ Events ]----------

    /**
     * Notes that a book came.
     */
    public function onBookAdded(object $event): iterable
    {
        return [];
    }

    // ----------[ Internals ]----------

    /**
     * Nothing to say.
     */
    private function allowed(): iterable
    {
        return [];
    }
}
