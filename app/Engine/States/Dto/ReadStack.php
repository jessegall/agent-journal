<?php

declare(strict_types=1);

namespace App\Engine\States\Dto;

use App\Engine\States\ActorState;

/**
 * The stack of an actor as it was read, with the states its frames hold.
 */
final readonly class ReadStack
{
    /**
     * @param  KnownStack  $stack
     * @param  list<ActorState>  $states  top first, as the frames
     */
    public function __construct(public KnownStack $stack, public array $states) {}
}
