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

    /**
     * The seconds to wait before the record is offered to the dock again, such as for a command that shows once it has
     * run a while; 0 for one that is ready.
     */
    public function dockDelaySeconds(): int;
}
