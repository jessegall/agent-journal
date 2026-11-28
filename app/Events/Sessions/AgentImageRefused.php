<?php

declare(strict_types=1);

namespace App\Events\Sessions;

use App\Support\ActorReference;
use App\Values\StartRequest;

/**
 * A start was refused because its agent image is not the verified one: the image, the start that was refused and
 * who asked for it, so a local development journal can record an image its own build archived and start again.
 */
final readonly class AgentImageRefused implements SessionEvent
{
    public function __construct(
        public string $imageReference,
        public StartRequest $request,
        public ActorReference $requester,
    ) {}
}
