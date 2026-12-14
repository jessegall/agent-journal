<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Dtos;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\JournalDto;

/**
 * The agent a version of files is made for.
 */
final class PublicationRequest extends JournalDto
{
    private function __construct(public readonly Actor $actor) {}

    /**
     * The request for the actor's files.
     */
    public static function of(Actor $actor): self
    {
        return new self($actor);
    }
}
