<?php

declare(strict_types=1);

namespace Domain\Chat\Docking\Contracts;

use App\Engine\Records\RecordReference;

/**
 * A record that can be docked in a chat as a card; an outside domain hands Chat its own through ChatApi::dock.
 */
interface Dockable
{
    /**
     * The record the card shows.
     */
    public function record(): RecordReference;

    /**
     * Whether the card waits for you, as a question does, so nothing pushes it out.
     */
    public function isWaiting(): bool;
}
