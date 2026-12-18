<?php

declare(strict_types=1);

namespace Domain\Chat\Docking\Contracts;

use App\Engine\Options\Option;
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
     * The seconds to wait before the record is offered to the dock; 0 offers it at once.
     */
    public function dockDelaySeconds(): int;

    /**
     * Whether the record is offered to the dock once the wait is over, such as a command that still runs.
     */
    public function isReadyToDock(): bool;

    /**
     * The seconds after the record ended before its cards that are not pinned close; none while they stay.
     *
     * @return Option<int>
     */
    public function closeDelaySeconds(): Option;
}
