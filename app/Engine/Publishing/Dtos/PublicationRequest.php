<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Dtos;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\JournalDto;
use App\Engine\Publishing\Enums\PublicationMode;

/**
 * The agent a version of files is made for, and whether a user publishes it or it publishes by itself.
 */
final class PublicationRequest extends JournalDto
{
    private function __construct(
        public readonly Actor $actor,
        public readonly PublicationMode $mode,
    ) {}

    /**
     * The request for the actor's files, published by a user.
     */
    public static function of(Actor $actor): self
    {
        return new self($actor, PublicationMode::ByHand);
    }

    /**
     * The request for the actor's files in the mode given.
     */
    public static function inMode(Actor $actor, PublicationMode $mode): self
    {
        return new self($actor, $mode);
    }

    /**
     * Whether the version publishes by itself, which leaves an agent's own edits for a user to review.
     */
    public function isAutomatic(): bool
    {
        return $this->mode->is(PublicationMode::Automatically);
    }
}
