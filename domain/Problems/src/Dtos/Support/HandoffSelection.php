<?php

declare(strict_types=1);

namespace Domain\Problems\Dtos\Support;

use App\Actors\ActorReference;
use App\Support\Data\RecordIdentity;

/**
 * The problem handoff a caller asks about: who it was handed to and the message it was handed over in.
 */
final readonly class HandoffSelection
{
    public function __construct(public ActorReference $recipient, public RecordIdentity $message) {}
}
