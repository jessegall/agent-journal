<?php

declare(strict_types=1);

namespace App\Engine\Records\Dto;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\JournalDto;

/**
 * The user for whom records wait, with every actor whose records are those of this user: the user and their agents.
 */
final class WaitingViewer extends JournalDto
{
    /**
     * @param  Actor  $actor
     * @param  list<string>  $actorIds
     */
    public function __construct(public readonly Actor $actor, public readonly array $actorIds) {}
}
