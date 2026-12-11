<?php

declare(strict_types=1);

namespace App\Engine\Actors\Contracts;

use App\Engine\Bus\Contracts\BusMessage;
use App\Http\Enums\Icon;

/**
 * An event that says what an actor did in plain words, such as an agent saving a memory.
 */
interface ActorActivity extends BusMessage
{
    /**
     * The actor who did it.
     */
    public function actorId(): string;

    /**
     * What the actor did in a few words, such as Saved memory 12.
     */
    public function activityLine(): string;

    /**
     * The icon that shows beside the line.
     */
    public function activityIcon(): Icon;

    /**
     * What else there is to say about it, each value under its label.
     *
     * @return array<string, string>
     */
    public function activityDetails(): array;
}
